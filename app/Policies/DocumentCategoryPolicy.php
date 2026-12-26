<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Services\Authorization\RoleAccess;

final class DocumentCategoryPolicy
{
    public function viewAny(User $actor): bool { return RoleAccess::is($actor, UserRole::Administrator); }
    public function view(User $actor, DocumentCategory $category): bool { return $this->viewAny($actor) && $category->exists; }
    public function create(User $actor): bool { return $this->viewAny($actor); }
    public function update(User $actor, DocumentCategory $category): bool { return $this->view($actor, $category); }
    public function deactivate(User $actor, DocumentCategory $category): bool { return $this->view($actor, $category); }
    public function selectForSubmission(User $actor, DocumentCategory $category): bool
    {
        return RoleAccess::is($actor, UserRole::Pengirim) && $category->exists
            && DocumentCategory::query()->whereKey($category->getKey())->where('is_active', true)->exists();
    }
}
