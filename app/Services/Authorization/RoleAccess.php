<?php

namespace App\Services\Authorization;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Auth\AccountAccess;

final class RoleAccess
{
    /** Deny deleted, stale-role, inactive or unapproved-domain accounts. */
    public static function role(User $actor): ?UserRole
    {
        if (! $actor->exists || $actor->isDirty([$actor->getKeyName(), 'role', 'is_active', 'email'])) {
            return null;
        }
        $current = User::query()->find($actor->getKey());
        if (! $current || AccountAccess::role($current) !== AccountAccess::role($actor)
            || ! AccountAccess::permits($current)) {
            return null;
        }

        return AccountAccess::role($current);
    }

    public static function is(User $actor, UserRole ...$roles): bool
    {
        return in_array(self::role($actor), $roles, true);
    }

    public static function reviewer(User $actor): bool
    {
        return self::is($actor, UserRole::Administrator, UserRole::KepalaCabang);
    }
}
