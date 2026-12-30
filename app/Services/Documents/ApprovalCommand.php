<?php

namespace App\Services\Documents;

use App\Enums\ActivityType;
use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Models\ApprovalHistory;
use App\Models\Document;
use App\Models\InAppNotification;
use App\Models\User;
use App\Services\Auth\AccountAccess;
use App\Services\ApprovalArtifacts\ArtifactRequest;
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RelatedAccess;
use App\Services\Authorization\RoleAccess;
use App\Services\Management\BusinessWrite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ApprovalCommand
{
    public function execute(User $actor, int $id, ApprovalAction $action, int $expectedHistory, ?string $notes = null): ApprovalHistory
    {
        [$ability, $next, $activity] = match ($action) {
            ApprovalAction::Review => ['review', DocumentStatus::PendingApproval, ActivityType::DocumentReviewed],
            ApprovalAction::Approve => ['approve', DocumentStatus::Approved, ActivityType::DocumentApproved],
            ApprovalAction::Reject => ['reject', DocumentStatus::Rejected, ActivityType::DocumentRejected],
            ApprovalAction::RequestRevision => ['requestRevision', DocumentStatus::RevisionRequired, ActivityType::RevisionRequested],
            default => abort(422),
        };
        abort_unless(RoleAccess::reviewer($actor), 403);
        $doc = DocumentAccess::visibleTo($actor)->findOrFail($id);
        Gate::forUser($actor)->authorize('view', $doc);
        abort_unless($doc->status === DocumentStatus::PendingApproval, 409, 'Pengajuan sudah berubah.');
        Gate::forUser($actor)->authorize($ability, $doc);
        $notes = preg_replace('/^\s+|\s+$/u', '', $notes ?? '');
        if ($notes === null) { throw ValidationException::withMessages(['notes' => 'Catatan tidak valid.']); }
        if (mb_strlen($notes) > 10000 || (in_array($action, [ApprovalAction::Reject, ApprovalAction::RequestRevision], true) && $notes === '')) {
            throw ValidationException::withMessages(['notes' => 'Catatan wajib untuk penolakan/revisi dan maksimal 10.000 karakter.']);
        }
        abort_unless($expectedHistory > 0, 422);
        $db = DB::connection();
        abort_unless($db->getDriverName() === 'mysql' ||
            (app()->environment('testing') && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:'), 503);

        // No named mutex here: independent reviewers may contend on the document row.
        // Lock the persisted actor first to serialize with role/deactivation/head transfer.
        return $db->transaction(function () use ($actor, $id, $ability, $action, $next, $activity, $expectedHistory, $notes): ApprovalHistory {
            $currentActor = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless(AccountAccess::role($currentActor) === AccountAccess::role($actor)
                && AccountAccess::permits($currentActor) && RoleAccess::reviewer($currentActor), 403);
            $doc = DocumentAccess::visibleTo($currentActor)->whereKey($id)->lockForUpdate()->firstOrFail();
            // A locking read sees the latest committed status even under MySQL REPEATABLE READ.
            abort_unless($doc->status === DocumentStatus::PendingApproval, 409, 'Pengajuan sudah diputuskan.');
            Gate::forUser($currentActor)->authorize($ability, $doc);
            $submission = RelatedAccess::histories($currentActor)->where('document_id', $doc->id)
                ->whereIn('action', [ApprovalAction::Submit->value, ApprovalAction::Resubmit->value])
                ->orderByDesc('id')->lockForUpdate()->firstOrFail();
            abort_unless($submission->id === $expectedHistory, 409, 'Versi pengajuan telah berubah. Muat ulang halaman.');
            $file = RelatedAccess::attachments($currentActor)->where('document_id', $doc->id)->findOrFail($submission->attachment_id);
            abort_unless(is_array($submission->metadata_snapshot) && isset($submission->metadata_snapshot['title'],
                $submission->metadata_snapshot['category_id'], $submission->metadata_snapshot['document_date']), 409);
            DocumentWorkflow::ensureStored($file);
            if ($action !== ApprovalAction::Review) {
                abort_unless($doc->status->allowsTransitionTo($next), 409);
                if (! $doc->forceFill(['status' => $next])->saveOrFail()) { throw new RuntimeException('Decision status save cancelled.'); }
            }
            $history = new ApprovalHistory;
            if (! $history->forceFill([
                'document_id' => $doc->id, 'user_id' => $currentActor->id, 'attachment_id' => $file->id,
                'action' => $action, 'previous_status' => DocumentStatus::PendingApproval, 'new_status' => $next,
                'notes' => $notes === '' ? null : $notes,
                'actor_name_snapshot' => $currentActor->name, 'actor_role_snapshot' => AccountAccess::role($currentActor),
                'metadata_snapshot' => $submission->metadata_snapshot,
            ])->saveOrFail()) { throw new RuntimeException('Decision history save cancelled.'); }
            if ($action === ApprovalAction::Approve) {
                ArtifactRequest::register($history, $file);
            }
            if ($action !== ApprovalAction::Review) {
                $notification = new InAppNotification;
                if (! $notification->forceFill([
                    'user_id' => $doc->user_id, 'approval_history_id' => $history->id,
                    'title' => $next->label(), 'message' => 'Dokumen #'.$doc->id.': '.$next->label().'. Lihat detail dokumen.',
                ])->saveOrFail()) { throw new RuntimeException('Decision notification save cancelled.'); }
            }
            BusinessWrite::log($currentActor, $activity, $action->label().' dokumen.', $doc->id);
            return $history;
        });
    }
}
