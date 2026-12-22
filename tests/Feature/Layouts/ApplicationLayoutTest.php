<?php

namespace Tests\Feature\Layouts;

use Tests\TestCase;

class ApplicationLayoutTest extends TestCase
{
    private function renderApplicationPreview(): string
    {
        $this->withoutVite();

        return view('app-preview')->render();
    }

    public function test_application_layout_displays_page_title(): void
    {
        $html = $this->renderApplicationPreview();

        $this->assertStringContainsString(
            'Application Layout Preview',
            $html
        );
    }

    public function test_application_layout_renders_main_sections(): void
    {
        $html = $this->renderApplicationPreview();

        $this->assertStringContainsString('<header', $html);
        $this->assertStringContainsString('<aside', $html);
        $this->assertStringContainsString('<main', $html);

        $this->assertStringContainsString(
            'Pratinjau Application Layout',
            $html
        );
    }

    public function test_application_layout_uses_dimension_tokens(): void
    {
        $html = $this->renderApplicationPreview();

        $this->assertStringContainsString(
            'h-topbar-height',
            $html
        );

        $this->assertStringContainsString(
            'w-sidebar-width',
            $html
        );

        $this->assertStringContainsString(
            'bg-sidebar',
            $html
        );
    }

    public function test_application_layout_has_accessible_skip_link(): void
    {
        $html = $this->renderApplicationPreview();

        $this->assertStringContainsString(
            'href="#main-content"',
            $html
        );

        $this->assertStringContainsString(
            'id="main-content"',
            $html
        );
    }
}
