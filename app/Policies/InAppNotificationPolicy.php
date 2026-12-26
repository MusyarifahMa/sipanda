<?php

namespace App\Policies;

use App\Models\InAppNotification;
use App\Models\User;
use App\Services\Authorization\RelatedAccess;
use App\Services\Authorization\RoleAccess;

final class InAppNotificationPolicy
{
    public function viewAny(User $actor): bool { return RoleAccess::role($actor) !== null; }
    public function view(User $actor, InAppNotification $notification): bool
    {
        return $notification->exists && RelatedAccess::notifications($actor)->whereKey($notification->getKey())->exists();
    }
    public function markRead(User $actor, InAppNotification $notification): bool { return $this->view($actor, $notification); }
}
