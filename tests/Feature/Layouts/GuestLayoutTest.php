<?php

namespace Tests\Feature\Layouts;

use Tests\TestCase;

class GuestLayoutTest extends TestCase
{
    private function renderGuestPreview(): string
    {
        $this->withoutVite();

        return view('guest-preview')->render();
    }

    public function test_guest_layout_displays_application_identity(): void
    {
        $html = $this->renderGuestPreview();

        $this->assertStringContainsString('e-Approval', $html);
        $this->assertStringContainsString('Datel Cilacap', $html);
        $this->assertStringContainsString('data-lucide="shield-check"', $html);
    }

    public function test_guest_layout_displays_page_title(): void
    {
        $html = $this->renderGuestPreview();

        $this->assertStringContainsString(
            'Guest Layout Preview',
            $html
        );
    }

    public function test_guest_layout_renders_page_content(): void
    {
        $html = $this->renderGuestPreview();

        $this->assertStringContainsString(
            'Pratinjau Guest Layout',
            $html
        );

        $this->assertStringContainsString(
            'Contoh Input',
            $html
        );
    }

    public function test_guest_layout_uses_responsive_design_tokens(): void
    {
        $html = $this->renderGuestPreview();

        $this->assertStringContainsString('min-h-dvh', $html);
        $this->assertStringContainsString('max-w-auth-card', $html);
        $this->assertStringContainsString('sm:p-8', $html);
    }
}
