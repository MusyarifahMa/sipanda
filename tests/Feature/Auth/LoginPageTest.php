<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_login_preview_renders_email_password_and_accessible_labels(): void
    {
        $this->withoutVite();
        $html = view('auth.login')->render();

        $this->assertStringContainsString('Masuk ke Sistem', $html);
        $this->assertStringContainsString('Datel Cilacap', $html);
        $this->assertStringContainsString('Email Perusahaan', $html);
        $this->assertStringContainsString('for="email"', $html);
        $this->assertStringContainsString('id="email"', $html);
        $this->assertStringContainsString('autocomplete="username"', $html);
        $this->assertStringContainsString('type="password"', $html);
        $this->assertStringContainsString('autocomplete="current-password"', $html);
        $this->assertStringContainsString('data-sipanda-password-toggle', $html);
        $this->assertStringContainsString('max-w-auth-card', $html);
    }

    public function test_login_preview_never_has_network_submission_or_registration(): void
    {
        $this->withoutVite();
        $html = view('auth.login')->render();

        $this->assertStringContainsString('method="dialog"', $html);
        $this->assertStringContainsString('data-sipanda-preview-login', $html);
        $this->assertStringNotContainsString('action=', $html);
        $this->assertStringNotContainsString('Daftar Akun', $html);
        $this->assertStringNotContainsString('name="otp"', $html);
        $this->assertStringNotContainsString('name="remember"', $html);
        $this->assertStringNotContainsString('atau NIK', $html);
        $this->assertStringNotContainsString('Lupa kata sandi?', $html);
        $this->assertStringContainsString('gunakan data contoh', $html);
    }

    public function test_login_renders_escaped_validation_messages_and_error_association(): void
    {
        $this->withoutVite();

        $html = view('auth.login', [
            'validation' => [
                'email' => ['Email wajib diisi'],
                'password' => ['<b>Kata sandi wajib diisi</b>'],
            ],
            'emailValue' => '<script>example</script>',
        ])->render();

        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertStringContainsString('aria-describedby="password-error"', $html);
        $this->assertStringContainsString('id="email-error"', $html);
        $this->assertStringContainsString('id="password-error"', $html);
        $this->assertSame(2, substr_count($html, 'aria-invalid="true"'));
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('&lt;b&gt;Kata sandi wajib diisi&lt;/b&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;example&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }
}
