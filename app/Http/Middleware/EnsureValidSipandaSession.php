<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\AccountAccess;
use App\Services\Auth\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureValidSipandaSession
{
    public function __construct(private readonly AuthenticationService $authentication) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();
        $lastActivity = $request->session()->get(AuthenticationService::LAST_ACTIVITY);
        $now = now()->getTimestamp();

        if (! $user instanceof User || ! AccountAccess::permits($user)
            || $guard->viaRemember()
            || $request->session()->get(AuthenticationService::AUTHENTICATED_ROLE) !== AccountAccess::role($user)?->value
            || ! is_int($lastActivity) || $lastActivity > $now
            || $now - $lastActivity >= (int) config('sipanda-auth.idle_seconds')) {
            $this->authentication->logout($request, 'invalid_session');

            return $request->expectsJson()
                ? response()->json(['message' => 'Sesi telah berakhir.'], 401)
                : redirect()->route('login')->with('status', 'Sesi telah berakhir. Silakan masuk kembali.');
        }

        $request->session()->put(AuthenticationService::LAST_ACTIVITY, $now);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
