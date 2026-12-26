<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Authorization\RelatedAccess;
use App\Services\Authorization\RoleAccess;

final class ActivityLogPolicy
{
    public function viewAny(User $actor): bool { return RoleAccess::is($actor, UserRole::Administrator); }
    public function view(User $actor, ActivityLog $log): bool
    {
        return $log->exists && RelatedAccess::logs($actor)->whereKey($log->getKey())->exists();
    }
}
