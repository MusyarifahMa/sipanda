<?php

namespace App\Policies;

use App\Models\DocumentAttachment;
use App\Models\User;
use App\Services\Authorization\RelatedAccess;
use App\Services\Authorization\RoleAccess;

final class DocumentAttachmentPolicy
{
    public function view(User $actor, DocumentAttachment $attachment): bool
    {
        return $attachment->exists && RelatedAccess::attachments($actor)->whereKey($attachment->getKey())->exists();
    }
    public function preview(User $actor, DocumentAttachment $attachment): bool { return $this->view($actor, $attachment); }
    public function download(User $actor, DocumentAttachment $attachment): bool
    {
        // Pengirim download not explicitly approved (DB-01 Q15).
        return RoleAccess::reviewer($actor) && $this->view($actor, $attachment);
    }
}
