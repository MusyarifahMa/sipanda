<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Authorization\RoleAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireSipandaRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $actor = $request->user('web');
        abort_unless($actor instanceof User, 403);
        $role = RoleAccess::role($actor);
        abort_unless($role !== null && in_array($role->value, $roles, true), 403);

        return $next($request);
    }
}
