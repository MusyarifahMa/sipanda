<?php

namespace Tests\Feature\Components;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class IconComponentTest extends TestCase
{
    public function test_icon_renders_with_default_size(): void
    {
        $html = Blade::render(
            '<x-ui.icon name="search" />'
        );

        $this->assertStringContainsString(
            'data-lucide="search"',
            $html
        );

        $this->assertStringContainsString(
            'size-icon-standard',
            $html
        );
    }

    public function test_icon_supports_small_size(): void
    {
        $html = Blade::render(
            '<x-ui.icon name="search" size="sm" />'
        );

        $this->assertStringContainsString(
            'size-icon-small',
            $html
        );
    }

    public function test_icon_supports_large_size(): void
    {
        $html = Blade::render(
            '<x-ui.icon name="search" size="lg" />'
        );

        $this->assertStringContainsString(
            'size-icon-large',
            $html
        );
    }

    public function test_icon_falls_back_to_default_size(): void
    {
        $html = Blade::render(
            '<x-ui.icon name="search" size="invalid" />'
        );

        $this->assertStringContainsString(
            'size-icon-standard',
            $html
        );
    }

    public function test_icon_supports_additional_attributes(): void
    {
        $html = Blade::render(
            '<x-ui.icon name="search"
                class="text-primary"
                id="search-icon"
            />'
        );

        $this->assertStringContainsString(
            'text-primary',
            $html
        );

        $this->assertStringContainsString(
            'id="search-icon"',
            $html
        );

        $this->assertStringContainsString(
            'size-icon-standard',
            $html
        );
    }

    public function test_icon_has_accessibility_attributes(): void
    {
        $html = Blade::render(
            '<x-ui.icon name="search" />'
        );

        $this->assertStringContainsString(
            'aria-hidden="true"',
            $html
        );

        $this->assertStringContainsString(
            'focusable="false"',
            $html
        );
    }
}
