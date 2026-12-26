<?php

namespace Database\Factories;

use App\Enums\ApprovalAction;
use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\ApprovalHistory;
use App\Models\DocumentAttachment;
use App\Models\User;
use App\Support\Database\FixtureGuard;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ApprovalHistory> */
class ApprovalHistoryFactory extends Factory
{
    /** An event needs an explicit attachment and actor; no unrelated random FKs. */
    public function definition(): array
    {
        FixtureGuard::environment();
        return ['notes' => null, 'metadata_snapshot' => null, 'created_at' => now()];
    }

    public function forEvent(DocumentAttachment $file, User $actor, ApprovalAction $action, ?string $notes = null): static
    {
        [$from, $to, $roles] = match ($action) {
            ApprovalAction::Submit => [DocumentStatus::Draft, DocumentStatus::PendingApproval, [UserRole::Pengirim]],
            ApprovalAction::Review => [DocumentStatus::PendingApproval, DocumentStatus::PendingApproval, [UserRole::KepalaCabang, UserRole::Administrator]],
            ApprovalAction::Approve => [DocumentStatus::PendingApproval, DocumentStatus::Approved, [UserRole::KepalaCabang, UserRole::Administrator]],
            ApprovalAction::Reject => [DocumentStatus::PendingApproval, DocumentStatus::Rejected, [UserRole::KepalaCabang, UserRole::Administrator]],
            ApprovalAction::RequestRevision => [DocumentStatus::PendingApproval, DocumentStatus::RevisionRequired, [UserRole::KepalaCabang, UserRole::Administrator]],
            ApprovalAction::Resubmit => [DocumentStatus::RevisionRequired, DocumentStatus::Resubmitted, [UserRole::Pengirim]],
            ApprovalAction::Requeue => [DocumentStatus::Resubmitted, DocumentStatus::PendingApproval, [UserRole::Pengirim]],
        };
        $doc = $file->document;
        if (! $actor->is_active || ! in_array($actor->role, $roles, true) ||
            ($actor->role === UserRole::Pengirim && $actor->id !== $doc->user_id) ||
            ($actor->role === UserRole::KepalaCabang && User::resolveActiveBranchHead()->id !== $actor->id)) {
            throw new \LogicException('Invalid fixture actor.');
        }
        if (in_array($action, [ApprovalAction::Reject, ApprovalAction::RequestRevision], true) && trim($notes ?? '') === '') {
            throw new \LogicException('Fixture notes required.');
        }
        return $this->state(fn () => [
            'document_id' => $doc->id,
            'attachment_id' => $file->id,
            'user_id' => $actor->id,
            'action' => $action,
            'previous_status' => $from,
            'new_status' => $to,
            'notes' => $notes,
            'actor_name_snapshot' => $actor->name,
            'actor_role_snapshot' => $actor->role,
            'metadata_snapshot' => in_array($action, [ApprovalAction::Submit, ApprovalAction::Resubmit], true) ? [
                'title' => $doc->title, 'document_number' => $doc->document_number,
                'document_date' => $doc->document_date?->toDateString(), 'description' => $doc->description,
                'category_id' => $doc->category_id, 'category_name' => $doc->category?->name,
            ] : null,
        ]);
    }
}
