<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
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
