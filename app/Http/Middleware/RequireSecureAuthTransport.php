<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireSecureAuthTransport
{
    public function handle(Request $request, Closure $next): Response
    {
        // Array cache/session is permitted only in isolated automated tests.
        if (! app()->environment('testing')) {
            $local = app()->environment('local');
            $permittedCaches = $local ? ['database', 'redis', 'file'] : ['database', 'redis'];
            abort_unless(config('session.driver') === 'database'
                && (int) config('session.lifetime') >= 30
                && config('session.http_only') === true
                && in_array(config('session.same_site'), ['lax', 'strict'], true)
                && in_array(config('cache.default'), $permittedCaches, true)
                && ($local || ($request->isSecure() && config('session.secure') === true)), 503,
                'Konfigurasi keamanan autentikasi belum siap.');
        }

        return $next($request);
    }
}
