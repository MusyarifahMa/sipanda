<?php

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Models\User;

final class AccountAccess
{
    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function allowsEmail(string $email): bool
    {
        $domain = substr(strrchr($email, '@') ?: '', 1);
        $domains = config('sipanda-auth.allowed_email_domains', []);

        return $domain !== '' && filter_var('x@'.$domain, FILTER_VALIDATE_EMAIL) !== false
            && is_array($domains) && in_array($domain, $domains, true);
    }

    // Avoid enum cast exceptions on old/unprovisioned/corrupted rows.
    public static function role(User $user): ?UserRole
    {
        $role = $user->getRawOriginal('role');

        return is_string($role) ? UserRole::tryFrom($role) : null;
    }

    public static function permits(User $user): bool
    {
        $role = self::role($user);
        if (! $user->is_active || $role === null
            || ! self::allowsEmail(self::normalizeEmail($user->email))) {
            return false;
        }

        // Q03: deny ambiguous active branch head configuration.
        return $role !== UserRole::KepalaCabang || User::query()->activeBranchHeads()->count() === 1;
    }
}
