<?php

namespace App\Support\Database;

use App\Enums\ActivityType;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\AccountAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/** Local bootstrap only. No default password, no takeover, no account replacement. */
final class InitialAccountProvisioner
{
    public function create(string $name, string $email, string $domain, UserRole $role, string $password, string $confirmation): User
    {
        FixtureGuard::environment();
        $email = AccountAccess::normalizeEmail($email);
        $domain = strtolower(trim($domain));
        if (! AccountAccess::allowsEmail($email)
            || substr(strrchr($email, '@') ?: '', 1) !== $domain) {
            throw new RuntimeException('Provisioning requires the configured approved company domain.');
        }
        $db = DB::connection();
        $memory = app()->environment('testing') && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:';
        if (! $memory && (! app()->environment('local') || $db->getDriverName() !== 'mysql' || $db->getConfig('host') !== '127.0.0.1' ||
            (int) $db->getConfig('port') !== 3306 ||
            $db->selectOne('SELECT DATABASE() AS name')->name !== 'sipanda' ||
            $db->selectOne('SELECT CURRENT_USER() AS account')->account !== 'sipanda_app@127.0.0.1')) {
            throw new RuntimeException('Provisioning requires local sipanda or test memory.');
        }
        if (! in_array($role, [UserRole::Administrator, UserRole::KepalaCabang], true)) {
            throw new RuntimeException('Only initial Administrator or Kepala Cabang is supported.');
        }
        $name = trim($name);
        Validator::make([
            'name' => $name, 'email' => $email, 'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(12)],
        ])->validate();
        if (strlen($password) > 72 || ! filter_var('x@'.$domain, FILTER_VALIDATE_EMAIL) ||
            substr(strrchr($email, '@'), 1) !== $domain) {
            throw new RuntimeException('Email must use the explicitly confirmed company domain; password must fit hash limits.');
        }
        return FixtureGuard::serialized($db, function () use ($name, $email, $role, $password): User {
            if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                throw new RuntimeException('Email already exists; no account changes made.');
            }
            if ($role === UserRole::KepalaCabang && User::query()->activeBranchHeads()->exists()) {
                throw new RuntimeException('An active Kepala Cabang already exists; no replacement.');
            }
            $user = new User;
            $user->forceFill(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'role' => $role, 'is_active' => true])->save();
            $log = new ActivityLog;
            $log->forceFill(['activity' => ActivityType::UserCreated, 'description' => 'Local bootstrap account ID '.$user->id])->save();
            return $user;
        });
    }
}
