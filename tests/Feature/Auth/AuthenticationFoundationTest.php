<?php

namespace Tests\Feature\Auth;

use App\Enums\ActivityType;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthenticationFoundationTest extends TestCase
{
    protected const CONNECTION = 'sipanda_auth01_memory';
    private bool $started = false;
    private const PASSWORD = 'Synthetic-Auth01-Test-Only!';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->assertTrue(app()->environment('testing'));
        $this->configureDatabase();
        $db = DB::connection(static::CONNECTION);
        $db->beginTransaction();
        $this->started = true;

        config([
            'sipanda-auth.allowed_email_domains' => ['example.test'],
            'cache.default' => 'array',
            'session.driver' => 'array',
            'session.connection' => static::CONNECTION,
            'session.lifetime' => 120,
            'session.encrypt' => false,
            'session.secure' => false,
        ]);
    }

    protected function configureDatabase(): void
    {
        config([
            'database.default' => static::CONNECTION,
            'database.connections.'.static::CONNECTION => [
                'driver' => 'sqlite', 'database' => ':memory:',
                'prefix' => '', 'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge(static::CONNECTION);
        Schema::clearResolvedInstance('db.schema');
        $this->app->forgetInstance('db.schema');
        $db = DB::connection(static::CONNECTION);
        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(':memory:', $db->getDatabaseName());
        $this->assertSame(1, (int) $db->selectOne('PRAGMA foreign_keys')->foreign_keys);
        $this->assertSame(0, Artisan::call('migrate', [
            '--database' => static::CONNECTION, '--force' => true,
        ]), Artisan::output());
    }

    protected function tearDown(): void
    {
        try {
            if ($this->started) {
                $db = DB::connection(static::CONNECTION);
                while ($db->transactionLevel() > 0) {
                    $db->rollBack();
                }
                DB::purge(static::CONNECTION);
            }
        } finally {
            parent::tearDown();
        }
    }

    private function user(string $email = 'sender@example.test', ?UserRole $role = UserRole::Pengirim, bool $active = true): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Synthetic AUTH User', 'email' => $email,
            'password' => self::PASSWORD, 'role' => $role, 'is_active' => $active,
        ])->save();

        return $user;
    }

    private function login(string $email, string $password = self::PASSWORD, array $extra = []): TestResponse
    {
        Auth::forgetGuards();
        return $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => $password,
            ...$extra,
        ]);
    }

    private function withResponseSession(TestResponse $response): void
    {
        $cookie = $response->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->withCookie(config('session.cookie'), $cookie->getValue());
        Auth::forgetGuards();
    }

    private function failed(string $email, string $password = 'wrong-password'): TestResponse
    {
        $response = $this->login($email, $password);
        $response->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest('web');
        return $response;
    }

    public function test_login_contract_for_all_three_roles(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = $this->user($role->value.'@example.test', $role);
            $response = $this->login(strtoupper($user->email).' ', self::PASSWORD, ['remember' => '1']);
            $response->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user, 'web');
            $this->assertNull($user->fresh()->remember_token);
            $this->assertNull($response->getCookie(Auth::guard('web')->getRecallerName()));
            $this->withResponseSession($response);
            $landing = $this->get('/dashboard');
            $landing->assertRedirect(route('dashboard.'.$role->value));
            $this->withResponseSession($landing);
            $this->get(route('dashboard.'.$role->value))->assertOk()->assertSee($role->label());
            Auth::forgetGuards();
            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest('web');
            Auth::forgetGuards();
            $this->withCookie(config('session.cookie'), str_repeat('x', 40));
        }
        $this->assertSame(3, ActivityLog::where('activity', ActivityType::Login->value)->count());
        $this->assertSame(3, ActivityLog::where('activity', ActivityType::Logout->value)->count());
    }

    public function test_login_screen_is_real_and_has_no_extra_auth_features(): void
    {
        $this->get('/login')->assertOk()->assertSee('Email Perusahaan')
            ->assertSee('name="_token"', false)->assertSee('method="POST"', false)
            ->assertDontSee('atau NIK')->assertDontSee('name="remember"', false);
        $this->assertFalse(app('router')->has('register'));
        $this->assertFalse(app('router')->has('password.request'));
        $this->assertFalse(app('router')->has('password.reset'));
        $this->get('/register')->assertNotFound();
    }

    public function test_guest_redirect_and_get_logout_is_not_supported(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/logout')->assertStatus(405);
    }

    public function test_wrong_password_and_unknown_account_have_same_message_and_safe_logs(): void
    {
        $this->user();
        $this->failed('sender@example.test');
        $this->failed('unknown@example.test');
        $this->assertSame(2, ActivityLog::where('activity', ActivityType::LoginFailed->value)->count());
        foreach (ActivityLog::all() as $log) {
            $this->assertNull($log->user_id);
            $this->assertStringNotContainsString('wrong-password', $log->description);
            $this->assertStringNotContainsString('sender@example.test', $log->description);
            $this->assertStringNotContainsString('unknown@example.test', $log->description);
        }
        $this->assertSame('Email atau kata sandi tidak valid.', session('errors')->first('email'));
        $this->assertNull(session()->getOldInput('password'));
    }

    public function test_domain_is_exact_and_blank_domain_configuration_fails_closed(): void
    {
        $this->user('staff@other.test');
        $this->failed('staff@other.test', self::PASSWORD);
        $this->user('staff@example.test.evil.test');
        $this->failed('staff@example.test.evil.test', self::PASSWORD);
        config(['sipanda-auth.allowed_email_domains' => []]);
        $this->user();
        $this->failed('sender@example.test', self::PASSWORD);
        $this->assertSame(0, ActivityLog::where('activity', ActivityType::Login->value)->count());
    }

    public function test_request_validation_rejects_missing_and_non_email_identity(): void
    {
        $this->from('/login')->post('/login', ['email' => '940218'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest('web');
        $this->assertSame(1, ActivityLog::where('activity', ActivityType::LoginFailed->value)->count());
    }

    public function test_inactive_and_invalid_roles_are_denied_without_cast_error(): void
    {
        $this->user('inactive@example.test', UserRole::Pengirim, false);
        $this->failed('inactive@example.test', self::PASSWORD);
        $this->user('unassigned@example.test', null, true);
        $this->failed('unassigned@example.test', self::PASSWORD);
        $bad = $this->user('corrupt@example.test');
        DB::table('users')->where('id', $bad->id)->update(['role' => 'unknown_role']);
        $this->failed('corrupt@example.test', self::PASSWORD);
        $this->assertSame(3, ActivityLog::where('activity', ActivityType::LoginFailed->value)->count());
    }

    public function test_duplicate_active_branch_heads_fail_closed(): void
    {
        $this->user('head1@example.test', UserRole::KepalaCabang);
        $this->user('head2@example.test', UserRole::KepalaCabang);
        $this->failed('head1@example.test', self::PASSWORD);
    }

    public function test_email_lock_starts_on_third_failure_cross_ip_and_expires_without_extension(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
        $this->failed($user->email);
        $this->travel(5)->minutes();
        $this->failed($user->email);
        $this->travel(4)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2']);
        $this->failed(strtoupper($user->email))->assertSessionHasErrors('email');
        $this->assertStringContainsString('dibatasi', session('errors')->first('email'));
        $this->travel(14)->minutes();
        $this->failed($user->email, self::PASSWORD);
        $this->assertStringContainsString('dibatasi', session('errors')->first('email'));
        $this->travel(1)->minutes();
        $this->login($user->email)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_success_resets_consecutive_failure_counter(): void
    {
        $user = $this->user();
        $this->failed($user->email);
        $this->failed($user->email);
        $response = $this->login($user->email);
        $response->assertRedirect(route('dashboard'));
        $this->withResponseSession($response);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->withCookie(config('session.cookie'), str_repeat('x', 40));
        $this->failed($user->email);
        $this->assertSame('Email atau kata sandi tidak valid.', session('errors')->first('email'));
    }

    public function test_ip_guard_is_additional_and_does_not_consume_email_attempts(): void
    {
        config(['sipanda-auth.ip_max_requests' => 2]);
        $this->freezeTime();
        $user = $this->user();
        $this->failed($user->email);
        $this->failed('unknown@example.test');
        $this->login($user->email)->assertStatus(429);
        $this->assertGuest('web');
        $this->travel(61)->seconds();
        $this->login($user->email)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_database_cache_enforces_lockout_on_isolated_connection(): void
    {
        config([
            'cache.default' => 'database',
            'cache.stores.database.connection' => static::CONNECTION,
            'cache.stores.database.lock_connection' => static::CONNECTION,
            'cache.stores.database.table' => 'cache',
            'cache.stores.database.lock_table' => 'cache_locks',
            'cache.prefix' => 'sipanda_auth01_'.bin2hex(random_bytes(8)),
        ]);
        $this->freezeTime();
        $user = $this->user();
        $this->failed($user->email);
        $this->failed($user->email);
        $this->failed($user->email);
        $this->failed($user->email, self::PASSWORD);
        $this->assertStringContainsString('dibatasi', session('errors')->first('email'));
        $this->travel(15)->minutes();
        $this->login($user->email)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_session_id_regenerates_and_logout_invalidates_database_session(): void
    {
        // Exercise actual database session persistence, isolated connection only.
        config(['session.driver' => 'database']);
        $guest = $this->get('/login');
        $guestId = $guest->getCookie(config('session.cookie'))->getValue();
        $this->withResponseSession($guest);
        $user = $this->user();
        $login = $this->login($user->email);
        $login->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
        $loginId = $login->getCookie(config('session.cookie'))->getValue();
        $this->assertNotSame($guestId, $loginId);
        $this->assertFalse(DB::table('sessions')->where('id', $guestId)->exists());
        $this->assertTrue(DB::table('sessions')->where('id', $loginId)->exists());

        $this->withResponseSession($login);
        $logout = $this->post('/logout');
        $logout->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->assertFalse(DB::table('sessions')->where('id', $loginId)->exists());
        $this->assertNotSame($loginId, $logout->getCookie(config('session.cookie'))->getValue());
        $this->withCookie(config('session.cookie'), $loginId);
        Auth::forgetGuards();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_idle_timeout_renews_on_authenticated_activity_then_expires_at_30_minutes(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $login = $this->login($user->email);
        $this->withResponseSession($login);
        $this->travel(29)->minutes();
        $active = $this->get(route('dashboard.pengirim'));
        $active->assertOk()->assertSessionHas(AuthenticationService::LAST_ACTIVITY, now()->getTimestamp());
        $this->withResponseSession($active);
        $this->travel(30)->minutes();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_deactivated_account_loses_access_on_next_protected_request(): void
    {
        $user = $this->user();
        $login = $this->login($user->email);
        $user->forceFill(['is_active' => false])->save();
        $this->withResponseSession($login);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_role_change_requires_fresh_login(): void
    {
        $user = $this->user();
        $login = $this->login($user->email);
        $user->forceFill(['role' => UserRole::Administrator])->save();
        $this->withResponseSession($login);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_payload_cannot_set_role_or_active_state(): void
    {
        $user = $this->user();
        $this->login($user->email, self::PASSWORD, [
            'role' => 'administrator', 'is_active' => true,
        ])->assertRedirect(route('dashboard'));
        $this->assertSame(UserRole::Pengirim, $user->fresh()->role);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_auth03_dashboard_uses_actual_identity_and_only_available_routes(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = $this->user($role->value.'@example.test', $role);
            $user->forceFill(['name' => '<script>synthetic</script>'])->save();
            $login = $this->login($user->email);
            $this->withResponseSession($login);
            $page = $this->get(route('dashboard.'.$role->value).'?role=administrator');
            $page->assertOk()
                ->assertSee('Dashboard '.$role->label())
                ->assertSee('&lt;script&gt;synthetic&lt;/script&gt;', false)
                ->assertDontSee('<script>synthetic</script>', false)
                ->assertSee('id="application-sidebar"', false)
                ->assertSee('id="application-mobile-sidebar"', false)
                ->assertSee('aria-current="page"', false)
                ->assertSee('action="'.route('logout').'"', false)
                ->assertSee('method="POST"', false)
                ->assertSee('name="_token"', false)
                ->assertDontSee('/ui-preview/', false)
                ->assertDontSee('data-sipanda-preview-search', false)
                ->assertDontSee('aria-label="Notifikasi', false)
                ->assertDontSee('Pengaturan Akun');
            if ($role === UserRole::Pengirim) {
                $page->assertDontSee('Persetujuan Dokumen')->assertDontSee(route('approvals.index'), false);
            } else {
                $page->assertSee('Persetujuan Dokumen')->assertSee(route('approvals.index'), false);
            }
            $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
            foreach (UserRole::cases() as $other) {
                if ($other !== $role) {
                    $page->assertDontSee(route('dashboard.'.$other->value), false);
                    $this->get(route('dashboard.'.$other->value))->assertForbidden();
                }
            }
            $this->post('/logout')->assertRedirect(route('login'));
            Auth::forgetGuards();
            $this->withCookie(config('session.cookie'), str_repeat('x', 40));
        }
    }

    public function test_auth03_login_and_logout_enforce_real_csrf_middleware(): void
    {
        // Laravel skips CSRF during ordinary feature tests. Override only that
        // test bypass, using the actual web middleware and isolated DB sessions.
        $this->app->bind(
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
            fn ($app) => new class($app, $app['encrypter']) extends \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken {
                protected function runningUnitTests(): bool { return false; }
            }
        );
        config(['session.driver' => 'database']);
        $user = $this->user();
        $guest = $this->get('/login')->assertOk();
        $this->assertStringContainsString('no-store', $guest->headers->get('Cache-Control'));
        $this->assertSame(1, preg_match('/name="_token" value="([^"]+)"/', $guest->getContent(), $token));
        $this->withResponseSession($guest);
        $this->login($user->email)->assertStatus(419);
        $this->assertGuest('web');
        $this->login($user->email, self::PASSWORD, ['_token' => 'invalid'])->assertStatus(419);
        $this->assertGuest('web');
        $login = $this->login($user->email, self::PASSWORD, ['_token' => $token[1]])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->withResponseSession($login);
        $page = $this->get(route('dashboard.pengirim'))->assertOk();
        $this->assertSame(1, preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $newToken));
        $this->assertNotSame($token[1], $newToken[1]);
        $this->withResponseSession($page);
        $this->post('/logout')->assertStatus(419);
        $this->assertAuthenticatedAs($user, 'web');
        $this->post('/logout', ['_token' => $token[1]])->assertStatus(419);
        $this->assertAuthenticatedAs($user, 'web');
        $this->post('/logout', ['_token' => $newToken[1]])->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_auth03_lockout_feedback_is_rendered_and_password_is_not_flashed(): void
    {
        $user = $this->user();
        $password = 'Synthetic-wrong-password';
        $this->failed($user->email, $password);
        $this->failed($user->email, $password);
        $response = $this->failed($user->email, $password);
        $this->withResponseSession($response);
        $this->get('/login')->assertOk()
            ->assertSee('Login dibatasi sementara')
            ->assertDontSee($password, false)
            ->assertDontSee('name="remember"', false);
    }
}
