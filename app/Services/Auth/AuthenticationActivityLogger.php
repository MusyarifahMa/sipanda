<?php

namespace App\Services\Auth;

use App\Enums\ActivityType;
use App\Models\ActivityLog;
use App\Models\User;

final class AuthenticationActivityLogger
{
    public function login(User $user): void
    {
        $this->write(ActivityType::Login, 'Login berhasil.', $user);
    }

    public function logout(User $user, string $reason = 'manual'): void
    {
        $description = match ($reason) {
            'invalid_session' => 'Sesi diakhiri: akun atau sesi tidak lagi memenuhi kebijakan.',
            default => 'Logout pengguna.',
        };

        $this->write(ActivityType::Logout, $description, $user);
    }

    // An attempted account is not an authenticated actor. Use nullable FK.
    // HMAC correlation avoids placing arbitrary submitted email/password in logs.
    public function failure(string $reason, ?string $email = null, ?User $attempted = null): void
    {
        $description = match ($reason) {
            'invalid_input' => 'Login gagal: isian tidak valid.',
            'domain' => 'Login gagal: domain belum diizinkan.',
            'locked' => 'Login dibatasi sementara.',
            'ip' => 'Login dibatasi: batas request jaringan.',
            default => 'Login gagal: kredensial atau akun tidak valid.',
        };
        if ($attempted !== null) {
            $description .= ' Akun yang dituju ID '.$attempted->getKey().'.';
        }
        if ($email !== null) {
            $description .= ' Referensi identitas: '.hash_hmac('sha256', $email, (string) config('app.key')).'.';
        }

        $this->write(ActivityType::LoginFailed, $description);
    }

    private function write(ActivityType $type, string $description, ?User $user = null): void
    {
        $log = new ActivityLog;
        $log->forceFill([
            'user_id' => $user?->getKey(),
            'activity' => $type,
            'description' => $description,
            'actor_name_snapshot' => $user?->name,
            'actor_role_snapshot' => $user ? AccountAccess::role($user) : null,
            'document_id' => null,
        ])->saveOrFail();
    }
}
