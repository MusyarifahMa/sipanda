<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Authorization\RoleAccess;

final class UserPolicy
{
    public function viewAny(User $actor): bool { return RoleAccess::is($actor, UserRole::Administrator); }
    public function view(User $actor, User $target): bool { return $this->viewAny($actor) && $target->exists; }
    public function create(User $actor): bool { return $this->viewAny($actor); }
    public function update(User $actor, User $target): bool { return $this->view($actor, $target); }
    public function deactivate(User $actor, User $target): bool
    {
        return $this->view($actor, $target) && ! $actor->is($target);
    }
    public function assignRole(User $actor, User $target): bool
    {
        return $this->deactivate($actor, $target);
    }
}
