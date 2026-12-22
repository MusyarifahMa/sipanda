<?php

namespace Database\Factories;

use App\Enums\ActivityType;
use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\User;
use App\Support\Database\FixtureGuard;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Synthetic graph builder, not the production workflow or policy. */
final class DocumentScenario
{
    public static function populate(Document $document, User $head, DocumentStatus $target): void
    {
        FixtureGuard::environment();
        if ($target === DocumentStatus::Draft) {
            return;
        }
        DB::transaction(function () use ($document, $head, $target): void {
            $owner = $document->owner;
            if ($document->status !== DocumentStatus::Draft || $document->approvalHistories()->exists() ||
                $document->attachments()->exists() || ! $owner->is_active || $owner->role !== UserRole::Pengirim ||
                ! $head->is_active || User::resolveActiveBranchHead()->id !== $head->id ||
                ! $document->category?->is_active || trim($document->title ?? '') === '' || ! $document->document_date) {
                throw new LogicException('Scenario prerequisites not met.');
            }
            ActivityLogFactory::new()->forActor($owner, ActivityType::DocumentCreated, $document)->create();
            $v1 = DocumentAttachmentFactory::new()->forVersion($document, 1)->create();
            ActivityLogFactory::new()->forActor($owner, ActivityType::FileUploaded, $document)->create();
            self::event($document, $v1, $owner, ApprovalAction::Submit, ActivityType::DocumentSubmitted);
            if ($target === DocumentStatus::PendingApproval) {
                return;
            }
            self::event($document, $v1, $head, ApprovalAction::Review, ActivityType::DocumentReviewed);
            if ($target === DocumentStatus::Approved) {
                self::event($document, $v1, $head, ApprovalAction::Approve, ActivityType::DocumentApproved);
            } elseif ($target === DocumentStatus::Rejected) {
                self::event($document, $v1, $head, ApprovalAction::Reject, ActivityType::DocumentRejected, 'Alasan sintetis.');
            } else {
                self::event($document, $v1, $head, ApprovalAction::RequestRevision, ActivityType::RevisionRequested, 'Catatan revisi sintetis.');
                if ($target === DocumentStatus::Resubmitted) {
                    $v2 = DocumentAttachmentFactory::new()->forVersion($document, 2)->create();
                    ActivityLogFactory::new()->forActor($owner, ActivityType::FileUploaded, $document)->create();
                    self::event($document, $v2, $owner, ApprovalAction::Resubmit, ActivityType::DocumentResubmitted);
                    self::event($document, $v2, $owner, ApprovalAction::Requeue);
                }
            }
        });
    }

    private static function event(Document $doc, DocumentAttachment $file, User $actor, ApprovalAction $action, ?ActivityType $activity = null, ?string $notes = null): void
    {
        $factory = ApprovalHistoryFactory::new()->forEvent($file, $actor, $action, $notes);
        $event = $factory->make();
        if ($event->previous_status !== $doc->status ||
            ($action !== ApprovalAction::Review && ! $doc->status->allowsTransitionTo($event->new_status))) {
            throw new LogicException('Invalid synthetic transition.');
        }
        $event->save();
        $doc->status = $event->new_status;
        if ($action === ApprovalAction::Submit) {
            $doc->submitted_at = $event->created_at;
            $doc->last_submitted_at = $event->created_at;
        } elseif ($action === ApprovalAction::Resubmit) {
            $doc->last_submitted_at = $event->created_at;
        }
        $doc->save();
        if ($activity) {
            ActivityLogFactory::new()->forActor($actor, $activity, $doc)->create();
        }
        if (! in_array($action, [ApprovalAction::Review, ApprovalAction::Requeue], true)) {
            InAppNotificationFactory::new()->forEvent($event)->create();
        }
    }

    /** Small original valid PDF, no real business material. */
    public static function pdf(): string
    {
        $stream = "BT /F1 12 Tf 36 100 Td (SIPANDA DB-03 synthetic fixture) Tj ET\n";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 160] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
