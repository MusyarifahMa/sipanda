<?php

namespace App\Policies;

use App\Models\ApprovalArtifact;
use App\Models\User;
use App\Services\Authorization\RelatedAccess;

final class ApprovalArtifactPolicy
{
    public function view(User $actor, ApprovalArtifact $artifact): bool
    {
        return $artifact->exists && RelatedAccess::artifacts($actor)->whereKey($artifact->getKey())->exists();
    }

    public function download(User $actor, ApprovalArtifact $artifact): bool
    {
        return $this->view($actor, $artifact)
            && RelatedAccess::artifacts($actor)->whereKey($artifact->getKey())->where('state', ApprovalArtifact::READY)->exists();
    }
}
