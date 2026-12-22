<?php

namespace Tests\Feature\Components;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class NavigationComponentsTest extends TestCase
{
    public function test_active_navigation_item_uses_page_semantics_and_design_tokens(): void
    {
        $html = Blade::render('<x-navigation.nav-item label="Dashboard" icon="layout-dashboard" href="/sample" :active="true" :count="3" />');

        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('bg-primary text-white', $html);
        $this->assertStringContainsString('href="/sample"', $html);
        $this->assertStringContainsString('data-lucide="layout-dashboard"', $html);
        $this->assertMatchesRegularExpression('/>3<\/span>/', $html);
    }

    public function test_inactive_item_does_not_claim_current_page(): void
    {
        $html = Blade::render('<x-navigation.nav-item label="Dokumen" icon="file-text" href="/sample" />');

        $this->assertStringNotContainsString('aria-current', $html);
        $this->assertStringContainsString('text-text-secondary', $html);
    }

    public function test_profile_preview_does_not_submit_logout_and_has_native_disclosure(): void
    {
        $html = Blade::render('<x-navigation.profile-dropdown name="Pengguna Contoh" role-label="Pengirim" account-url="/sample" />');

        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('<summary', $html);
        $this->assertStringContainsString('Pengaturan Akun', $html);
        $this->assertStringContainsString('Keluar (belum tersedia)', $html);
        $this->assertMatchesRegularExpression('/<button\b[^>]*\bdisabled\b/', $html);
        $this->assertStringNotContainsString('<form', $html);
    }

    public function test_profile_escapes_untrusted_names(): void
    {
        $html = Blade::render('<x-navigation.profile-dropdown :name="$name" role-label="Pengirim" />', ['name' => '<script>test</script>']);

        $this->assertStringContainsString('&lt;script&gt;test&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_preview_search_is_non_network_and_has_accessible_label(): void
    {
        $html = Blade::render('<x-navigation.search id="sample-search" placeholder="Cari" />');

        $this->assertStringContainsString('method="dialog"', $html);
        $this->assertStringContainsString('data-sipanda-preview-search', $html);
        $this->assertStringContainsString('for="sample-search"', $html);
        $this->assertStringContainsString('id="sample-search"', $html);
        $this->assertStringContainsString('role="search"', $html);
    }
}
