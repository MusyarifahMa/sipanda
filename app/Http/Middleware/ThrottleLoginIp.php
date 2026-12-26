<?php

namespace App\Http\Middleware;

use App\Services\Auth\AuthenticationActivityLogger;
use App\Services\Auth\LoginRateLimiter;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ThrottleLoginIp
{
    public function __construct(
        private readonly LoginRateLimiter $limiter,
        private readonly AuthenticationActivityLogger $logger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $allowed = $this->limiter->consumeIpRequest($request->ip() ?? 'unknown');
        } catch (LockTimeoutException) {
            abort(503, 'Layanan login sedang sibuk. Coba kembali.');
        }

        if (! $allowed) {
            $this->logger->failure('ip');
            // Fixed window; do not extend the email lock or add email failures.
            return response('Terlalu banyak permintaan login. Coba kembali sebentar lagi.', 429)
                ->header('Retry-After', (string) config('sipanda-auth.ip_window_seconds'))
                ->header('Cache-Control', 'no-store');
        }

        return $next($request);
    }
}
