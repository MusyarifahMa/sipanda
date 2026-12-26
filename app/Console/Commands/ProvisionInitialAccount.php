<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Services\Auth\AccountAccess;
use App\Support\Database\InitialAccountProvisioner;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProvisionInitialAccount extends Command
{
    protected $signature = 'sipanda:provision-initial';
    protected $description = 'Create an explicitly approved local bootstrap account (no default credentials)';

    public function handle(InitialAccountProvisioner $provisioner): int
    {
        if (! app()->environment('local') || ! $this->input->isInteractive()) {
            $this->error('Interactive local-only command.');
            return self::FAILURE;
        }
        $role = UserRole::from($this->choice('Role', ['administrator', 'kepala_cabang']));
        $domain = (string) $this->ask('Confirmed company email domain (without @)');
        $name = (string) $this->ask('Name');
        $email = (string) $this->ask('Company email');
        $email = AccountAccess::normalizeEmail($email);
        $domain = strtolower(trim($domain));
        if (! AccountAccess::allowsEmail($email)
            || substr(strrchr($email, '@') ?: '', 1) !== $domain
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provisioning refused: approved corporate email domain is not configured or does not match.');
            return self::FAILURE;
        }
        if (! $this->confirm('Create this account in local sipanda?', false)) {
            return self::FAILURE;
        }
        $password = (string) $this->secret('Password (min 12 characters)', false);
        $confirmation = (string) $this->secret('Confirm password', false);
        try {
            $user = $provisioner->create($name, $email, $domain, $role, $password, $confirmation);
            $this->info('Created account ID '.$user->id.'; no password printed.');
            return self::SUCCESS;
        } catch (ValidationException|RuntimeException $exception) {
            // QueryException extends RuntimeException; do not disclose SQL/bindings.
            $this->error('Provisioning refused or failed. Review domain, input, duplicate email, active head and connection.');
            return self::FAILURE;
        }
    }
}
