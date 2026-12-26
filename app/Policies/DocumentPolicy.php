<?php

namespace App\Policies;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\User;
use App\Services\Authorization\DocumentAccess;
use App\Services\Authorization\RoleAccess;

final class DocumentPolicy
{
    public function viewAny(User $actor): bool { return RoleAccess::role($actor) !== null; }
    public function view(User $actor, Document $document): bool { return DocumentAccess::current($actor, $document) !== null; }
    public function create(User $actor): bool { return RoleAccess::is($actor, UserRole::Pengirim); }

    private function ownerStatus(User $actor, Document $document, DocumentStatus ...$statuses): bool
    {
        return $this->create($actor)
            && in_array(DocumentAccess::current($actor, $document)?->status, $statuses, true);
    }

    public function update(User $actor, Document $document): bool
    {
        return $this->ownerStatus($actor, $document, DocumentStatus::Draft, DocumentStatus::RevisionRequired);
    }
    public function upload(User $actor, Document $document): bool { return $this->update($actor, $document); }
    public function submit(User $actor, Document $document): bool
    {
        return $this->ownerStatus($actor, $document, DocumentStatus::Draft);
    }
    public function resubmit(User $actor, Document $document): bool
    {
        return $this->ownerStatus($actor, $document, DocumentStatus::RevisionRequired);
    }
    public function review(User $actor, Document $document): bool
    {
        if (! RoleAccess::reviewer($actor)) {
            return false;
        }
        $current = DocumentAccess::current($actor, $document);

        return $current?->status === DocumentStatus::PendingApproval
            && $current->latestSubmittedHistory()->exists();
    }
    public function approve(User $actor, Document $document): bool { return $this->review($actor, $document); }
    public function reject(User $actor, Document $document): bool { return $this->review($actor, $document); }
    public function requestRevision(User $actor, Document $document): bool { return $this->review($actor, $document); }
}
