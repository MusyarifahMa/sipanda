<?php

namespace Tests\Feature\Layouts;

use App\Support\NavigationPreview;
use Tests\TestCase;

class NavigationLayoutTest extends TestCase
{
    private function renderRole(string $role, string $section = 'dashboard'): string
    {
        $this->withoutVite();
        $navigation = NavigationPreview::make($role, $section);

        return view('app-preview', compact('navigation'))->render();
    }

    public function test_administrator_navigation_has_management_and_approval_preview(): void
    {
        $html = $this->renderRole('administrator');

        $this->assertStringContainsString('Manajemen Pengguna', $html);
        $this->assertStringContainsString('Manajemen Kategori', $html);
        $this->assertStringContainsString('Seluruh Dokumen', $html);
        $this->assertStringContainsString('Activity Log', $html);
        $this->assertStringContainsString('/administrator/approvals', $html);
        $this->assertStringContainsString('Persetujuan Dokumen', $html);
        $this->assertStringNotContainsString('Buat Pengajuan', $html);
    }

    public function test_kepala_cabang_navigation_contains_approval_and_history(): void
    {
        $html = $this->renderRole('kepala-cabang');

        $this->assertStringContainsString('Dokumen Masuk', $html);
        $this->assertStringContainsString('Persetujuan Dokumen', $html);
        $this->assertStringContainsString('Riwayat Persetujuan', $html);
        $this->assertStringNotContainsString('Manajemen Pengguna', $html);
    }

    public function test_pengirim_navigation_contains_owned_documents_and_submission(): void
    {
        $html = $this->renderRole('pengirim');

        $this->assertStringContainsString('Buat Pengajuan', $html);
        $this->assertStringContainsString('Dokumen Saya', $html);
        $this->assertStringContainsString('Riwayat Pengajuan', $html);
        $this->assertStringNotContainsString('/pengirim/approvals', $html);
        $this->assertStringNotContainsString('Manajemen Kategori', $html);
    }

    public function test_active_state_and_drawer_have_distinct_accessible_ids(): void
    {
        $html = $this->renderRole('kepala-cabang', 'inbox');

        $this->assertSame(2, substr_count($html, 'aria-current="page"'));
        $this->assertSame(1, substr_count($html, 'id="application-sidebar"'));
        $this->assertSame(1, substr_count($html, 'id="application-mobile-sidebar"'));
        $this->assertSame(1, substr_count($html, 'id="application-search"'));
        $this->assertSame(1, substr_count($html, 'id="mobile-application-search"'));
        $this->assertStringContainsString('aria-controls="application-mobile-sidebar"', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringContainsString('data-sipanda-drawer-close', $html);
        $this->assertStringContainsString('href="#main-content"', $html);
    }
}
