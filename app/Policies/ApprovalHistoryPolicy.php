<?php

namespace App\Policies;

use App\Models\ApprovalHistory;
use App\Models\User;
use App\Services\Authorization\RelatedAccess;

final class ApprovalHistoryPolicy
{
    public function view(User $actor, ApprovalHistory $history): bool
    {
        return $history->exists && RelatedAccess::histories($actor)->whereKey($history->getKey())->exists();
    }
}
