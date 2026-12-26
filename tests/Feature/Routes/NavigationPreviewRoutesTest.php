<?php

namespace Tests\Feature\Routes;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NavigationPreviewRoutesTest extends TestCase
{
    private function registerLocalPreviews(): void
    {
        // The default test environment does not register preview routes.
        $this->app->instance('env', 'local');
        require base_path('routes/ui-preview.php');
        $this->withoutVite();
    }

    public function test_local_navigation_routes_render_all_roles(): void
    {
        $this->registerLocalPreviews();

        $this->get('/ui-preview/navigation/administrator')->assertOk()->assertSee('Dashboard Administrator');
        $this->get('/ui-preview/navigation/kepala-cabang')->assertOk()->assertSee('Dashboard Kepala Cabang');
        $this->get('/ui-preview/navigation/pengirim')->assertOk()->assertSee('Dashboard Pengirim');
        $this->get('/ui-preview/navigation/kepala-cabang/inbox')->assertOk()->assertSee('Dokumen Masuk');
        $this->get('/ui-preview/app')->assertOk()->assertSee('Pratinjau Application Layout');
    }

    public function test_local_preview_rejects_unknown_roles_and_unavailable_sections(): void
    {
        $this->registerLocalPreviews();

        $this->get('/ui-preview/navigation/unknown')->assertNotFound();
        $this->get('/ui-preview/navigation/administrator/approvals')->assertOk()->assertSee('Persetujuan Dokumen');
        $this->get('/ui-preview/navigation/pengirim/approvals')->assertNotFound();
        $this->get('/ui-preview/navigation/pengirim/users')->assertNotFound();
    }

    public function test_login_preview_and_validation_state_are_get_only(): void
    {
        $this->registerLocalPreviews();

        $this->get('/ui-preview/login')->assertOk()->assertSee('Masuk ke Sistem');
        $this->get('/ui-preview/login?state=validation')->assertOk()->assertSee('Email perusahaan wajib diisi.');
        $this->post('/ui-preview/login')->assertStatus(405);
    }

    public function test_preview_routes_are_not_registered_outside_local(): void
    {
        $this->assertFalse(Route::has('ui-preview.navigation'));
        $this->assertFalse(Route::has('ui-preview.login'));
        $this->get('/ui-preview/login')->assertNotFound();
    }

    public function test_local_route_callbacks_also_reject_non_local_environment(): void
    {
        $this->registerLocalPreviews();
        $this->app->instance('env', 'production');

        foreach (['/ui-preview', '/ui-preview/guest', '/ui-preview/app',
            '/ui-preview/navigation/administrator', '/ui-preview/login'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }
}
