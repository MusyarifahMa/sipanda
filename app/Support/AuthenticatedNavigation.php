<?php

namespace App\Support;

use App\Models\User;
use App\Services\Authorization\RoleAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/** Presentation only: never grants access to an endpoint. */
final class AuthenticatedNavigation
{
    public static function make(User $actor, Request $request): array
    {
        $role = RoleAccess::role($actor);
        abort_unless($role !== null, 403);

        // Only routes actually implemented in AUTH-03 are exposed. Future business
        // entries require both a registered route and its own authorization contract.
        $route = 'dashboard.'.$role->value;
        $items = [];
        if (Route::has($route)) {
            $items[] = [
                'label' => 'Dashboard',
                'icon' => 'layout-dashboard',
                'href' => route($route),
                'active' => $request->routeIs($route),
            ];
        }

        return [
            'name' => $actor->name,
            'roleLabel' => $role->label(),
            'items' => $items,
            'logoutUrl' => Route::has('logout') ? route('logout') : null,
        ];
    }
}
