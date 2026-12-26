<?php

namespace App\Services\Auth;

use Closure;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class LoginRateLimiter
{
    public function emailKey(string $email): string
    {
        return 'sipanda:auth:email:'.hash('sha256', $email);
    }

    // Serialize credential checks and counter updates across requests for one email.
    // Default cache must be shared and support atomic locks (database in local baseline).
    public function forEmail(string $email, Closure $callback): mixed
    {
        return Cache::lock($this->emailKey($email).':mutex', 60)->block(5, $callback);
    }

    // These three methods must be called within forEmail().
    public function remainingLockSeconds(string $email): int
    {
        $key = $this->emailKey($email);
        $state = Cache::get($key, []);
        $until = (int) ($state['until'] ?? 0);
        if ($until === 0) {
            return 0;
        }
        $remaining = $until - now()->getTimestamp();
        if ($remaining <= 0) {
            Cache::forget($key);
            return 0;
        }

        return $remaining;
    }

    public function recordFailure(string $email): bool
    {
        $key = $this->emailKey($email);
        $state = Cache::get($key, []);
        $count = (int) ($state['failures'] ?? 0) + 1;
        if ($count >= (int) config('sipanda-auth.max_failures')) {
            $seconds = (int) config('sipanda-auth.lockout_seconds');
            // Clock starts at the THIRD failure, not the first.
            if (! Cache::put($key, ['failures' => $count, 'until' => now()->getTimestamp() + $seconds], $seconds)) {
                throw new RuntimeException('Cannot persist authentication lockout.');
            }
            return true;
        }
        // Consecutive failures carry over until success or lock expiry.
        if (! Cache::forever($key, ['failures' => $count, 'until' => 0])) {
            throw new RuntimeException('Cannot persist authentication failure count.');
        }
        return false;
    }

    public function clear(string $email): void
    {
        $key = $this->emailKey($email);
        if (Cache::has($key) && ! Cache::forget($key)) {
            throw new RuntimeException('Cannot clear authentication failure count.');
        }
    }

    public function consumeIpRequest(string $ip): bool
    {
        $key = 'sipanda:auth:ip:'.hash('sha256', $ip);
        return Cache::lock($key.':mutex', 15)->block(5, function () use ($key): bool {
            $now = now()->getTimestamp();
            $window = (int) config('sipanda-auth.ip_window_seconds');
            $state = Cache::get($key, []);
            if ((int) ($state['until'] ?? 0) <= $now) {
                $state = ['count' => 0, 'until' => $now + $window];
            }
            if ((int) $state['count'] >= (int) config('sipanda-auth.ip_max_requests')) {
                return false;
            }
            $state['count']++;
            if (! Cache::put($key, $state, max(1, $state['until'] - $now))) {
                throw new RuntimeException('Cannot persist authentication IP limit.');
            }
            return true;
        });
    }
}
