<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\Authorization\RoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class RoleDashboardController
{
    public function landing(Request $request): RedirectResponse
    {
        $actor = $request->user('web');
        abort_unless($actor instanceof User, 403);
        $role = RoleAccess::role($actor);
        abort_unless($role !== null, 403);

        return redirect()->route('dashboard.'.$role->value);
    }

    /** Authenticated shell only; business dashboard data is a later milestone. */
    public function show(Request $request): View
    {
        $actor = $request->user('web');
        abort_unless($actor instanceof User, 403);

        return view('auth.session-ready', [
            'navigation' => \App\Support\AuthenticatedNavigation::make($actor, $request),
        ]);
    }
}
