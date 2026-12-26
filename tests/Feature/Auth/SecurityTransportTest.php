<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\RequireSecureAuthTransport;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

final class SecurityTransportTest extends TestCase
{
    public function test_production_transport_requires_https_and_secure_session_configuration(): void
    {
        $this->app->instance('env', 'production');
        try {
            $valid = [
                'session.driver' => 'database',
                'session.lifetime' => 30,
                'session.http_only' => true,
                'session.same_site' => 'lax',
                'session.secure' => true,
                'cache.default' => 'database',
            ];
            $middleware = new RequireSecureAuthTransport;
            $next = fn () => response('ok');
            config($valid);
            $this->assertSame(200, $middleware->handle(Request::create('https://example.test/login'), $next)->getStatusCode());
            foreach ([
                ['http://example.test/login', []],
                ['https://example.test/login', ['session.secure' => false]],
                ['https://example.test/login', ['session.http_only' => false]],
                ['https://example.test/login', ['session.same_site' => 'none']],
                ['https://example.test/login', ['session.driver' => 'array']],
                ['https://example.test/login', ['session.lifetime' => 29]],
                ['https://example.test/login', ['cache.default' => 'array']],
            ] as [$url, $overrides]) {
                config(array_replace($valid, $overrides));
                try {
                    $middleware->handle(Request::create($url), $next);
                    $this->fail('Unsafe transport accepted.');
                } catch (HttpExceptionInterface $exception) {
                    $this->assertSame(503, $exception->getStatusCode());
                }
            }
        } finally {
            $this->app->instance('env', 'testing');
        }
    }
}
