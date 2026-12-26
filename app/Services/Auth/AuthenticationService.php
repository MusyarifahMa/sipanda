<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

final class AuthenticationService
{
    public const LAST_ACTIVITY = 'sipanda.auth.last_activity';
    public const AUTHENTICATED_ROLE = 'sipanda.auth.role';

    public function __construct(
        private readonly LoginRateLimiter $limiter,
        private readonly AuthenticationActivityLogger $logger,
    ) {}

    public function login(Request $request, string $email, string $password): void
    {
        if (! AccountAccess::allowsEmail($email)) {
            $this->logger->failure('domain', $email);
            $this->invalid();
        }

        try {
            $this->limiter->forEmail($email, function () use ($request, $email, $password): void {
                if ($this->limiter->remainingLockSeconds($email) > 0) {
                    $this->logger->failure('locked', $email);
                    $this->locked();
                }

                $guard = Auth::guard('web');
                // Built-in provider validates the existing password hash, with no remember cookie.
                $authenticated = $guard->attemptWhen(
                    ['email' => $email, 'password' => $password],
                    fn (User $user): bool => AccountAccess::permits($user)
                        && hash_equals(AccountAccess::normalizeEmail($user->email), $email),
                    false,
                );
                if (! $authenticated) {
                    $attempted = $guard->getLastAttempted();
                    $locked = $this->limiter->recordFailure($email);
                    $this->logger->failure('credentials', $email, $attempted instanceof User ? $attempted : null);
                    if ($locked) {
                        $this->locked();
                    }
                    $this->invalid();
                }

                try {
                    $this->limiter->clear($email);
                    $request->session()->regenerate(true);
                    $request->session()->put(self::LAST_ACTIVITY, now()->getTimestamp());
                    $request->session()->put(self::AUTHENTICATED_ROLE, AccountAccess::role($guard->user())->value);
                    $this->logger->login($guard->user());
                } catch (Throwable $e) {
                    // No successful session if security/audit persistence fails.
                    $this->invalidate($request);
                    throw $e;
                }
            });
        } catch (LockTimeoutException) {
            abort(503, 'Layanan login sedang sibuk. Coba kembali.');
        }
    }

    public function logout(Request $request, string $reason = 'manual'): void
    {
        $user = Auth::guard('web')->user();
        // Always invalidate, even if audit persistence fails.
        try {
            if ($user instanceof User) {
                $this->logger->logout($user, $reason);
            }
        } finally {
            $this->invalidate($request);
        }
    }

    private function invalidate(Request $request): void
    {
        try {
            Auth::guard('web')->logout();
        } finally {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak valid.'])->redirectTo(route('login'));
    }

    private function locked(): never
    {
        throw ValidationException::withMessages(['email' => 'Login dibatasi sementara selama maksimal 15 menit. Coba kembali setelah masa penguncian berakhir.'])->redirectTo(route('login'));
    }
}
