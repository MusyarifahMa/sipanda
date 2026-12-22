<?php

namespace Tests\Feature\Components;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    public function test_button_defaults_to_non_submitting_and_supports_disabled(): void
    {
        $html = Blade::render('<x-ui.button :disabled="true" icon="plus">Tambah</x-ui.button>');

        $this->assertStringContainsString('type="button"', $html);
        $this->assertMatchesRegularExpression('/<button\b[^>]*\bdisabled(?:\s|=|>)/', $html);
        $this->assertStringContainsString('bg-primary', $html);
        $this->assertStringContainsString('data-lucide="plus"', $html);
    }

    public function test_icon_button_has_accessible_name_and_submit_type(): void
    {
        $html = Blade::render('<x-ui.icon-button name="search" label="Cari dokumen" type="submit" />');

        $this->assertStringContainsString('aria-label="Cari dokumen"', $html);
        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('data-lucide="search"', $html);
    }

    public function test_label_and_input_support_required_and_invalid_state(): void
    {
        $html = Blade::render('<x-forms.label for="email" :required="true">Email</x-forms.label>
            <x-forms.input name="email" type="email" :invalid="true" required aria-describedby="email-error" />');

        $this->assertStringContainsString('for="email"', $html);
        $this->assertStringContainsString('id="email"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="email-error"', $html);
        $this->assertStringContainsString('border-danger', $html);
    }

    public function test_input_escapes_untrusted_values(): void
    {
        $html = Blade::render('<x-forms.input name="title" :value="$value" />', ['value' => '<script>alert(1)</script>']);

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_password_does_not_render_a_value_and_has_toggle_label(): void
    {
        $html = Blade::render('<x-forms.password name="password" value="secret-example" autocomplete="new-password" />');

        $this->assertStringContainsString('type="password"', $html);
        $this->assertStringContainsString('data-sipanda-password-toggle', $html);
        $this->assertStringContainsString('aria-label="Tampilkan kata sandi"', $html);
        $this->assertStringContainsString('autocomplete="new-password"', $html);
        $this->assertStringNotContainsString('secret-example', $html);
    }

    public function test_textarea_escapes_value(): void
    {
        $html = Blade::render('<x-forms.textarea name="notes" :value="$value" />', ['value' => '</textarea><script>test</script>']);

        $this->assertStringContainsString('name="notes"', $html);
        $this->assertStringContainsString('&lt;/textarea&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_select_supports_selected_option_and_placeholder(): void
    {
        $html = Blade::render('<x-forms.select name="category" :options="[1 => \'Operasional\', 2 => \'Administrasi\']" :selected="2" placeholder="Pilih" />');

        $this->assertStringContainsString('Pilih', $html);
        $this->assertMatchesRegularExpression('/<option value="2"\s+selected[^>]*>Administrasi<\/option>/', $html);
    }

    public function test_checkbox_renders_checked_state(): void
    {
        $html = Blade::render('<x-forms.checkbox name="remember" :checked="true">Ingat saya</x-forms.checkbox>');

        $this->assertStringContainsString('type="checkbox"', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*\bchecked\b[^>]*>/', $html);
        $this->assertStringContainsString('Ingat saya', $html);
    }

    public function test_input_error_renders_escaped_messages(): void
    {
        $html = Blade::render('<x-forms.input-error id="email-error" :messages="$messages" />', ['messages' => ['<b>Wajib diisi</b>']]);

        $this->assertStringContainsString('id="email-error"', $html);
        $this->assertStringContainsString('&lt;b&gt;Wajib diisi&lt;/b&gt;', $html);
    }

    public function test_statistic_card_uses_tone_and_value(): void
    {
        $html = Blade::render('<x-ui.statistic-card label="Contoh" value="21" tone="warning" icon="clock" />');

        $this->assertStringContainsString('Contoh', $html);
        $this->assertStringContainsString('21', $html);
        $this->assertStringContainsString('bg-warning-light', $html);
        $this->assertStringContainsString('data-lucide="clock"', $html);
    }

    public function test_status_badge_keeps_explicit_label_and_tone(): void
    {
        $html = Blade::render('<x-ui.status-badge label="Contoh status" tone="info" />');

        $this->assertStringContainsString('Contoh status', $html);
        $this->assertStringContainsString('bg-info-light', $html);
    }

    public function test_danger_alert_has_semantic_role(): void
    {
        $html = Blade::render('<x-feedback.alert tone="danger" title="Kesalahan">Periksa input</x-feedback.alert>');

        $this->assertStringContainsString('role="alert"', $html);
        $this->assertStringContainsString('Kesalahan', $html);
        $this->assertStringContainsString('Periksa input', $html);
    }

    public function test_modal_renders_accessible_dialog_and_close_button(): void
    {
        $html = Blade::render('<x-feedback.modal id="sample" title="Contoh" description="Deskripsi">Isi</x-feedback.modal>');

        $this->assertStringContainsString('<dialog', $html);
        $this->assertStringContainsString('aria-labelledby="sample-title"', $html);
        $this->assertStringContainsString('aria-describedby="sample-description"', $html);
        $this->assertStringContainsString('data-modal-close', $html);
    }

    public function test_confirmation_dialog_submits_only_the_supplied_form(): void
    {
        $html = Blade::render('<x-feedback.confirmation-dialog id="confirm" message="Lanjutkan?" form-id="sample-form" />');

        $this->assertStringContainsString('Lanjutkan?', $html);
        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringContainsString('form="sample-form"', $html);
        $this->assertStringContainsString('data-modal-close', $html);
    }

    public function test_table_renders_header_and_body_slots(): void
    {
        $html = Blade::render('<x-tables.table caption="Contoh"><x-slot:head><tr><th scope="col">Nama</th></tr></x-slot:head><tr><td>Data A</td></tr></x-tables.table>');

        $this->assertStringContainsString('<thead', $html);
        $this->assertStringContainsString('scope="col"', $html);
        $this->assertStringContainsString('<tbody', $html);
        $this->assertStringContainsString('Data A', $html);
    }

    public function test_pagination_renders_current_page_and_next_link(): void
    {
        $paginator = new LengthAwarePaginator(['a'], 3, 1, 1, ['path' => '/ui-preview']);
        $html = Blade::render('<x-tables.pagination :paginator="$paginator" />', compact('paginator'));

        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('rel="next"', $html);
        $this->assertStringContainsString('Menampilkan 1–1 dari 3 data', $html);
    }

    public function test_empty_state_renders_content_and_action(): void
    {
        $html = Blade::render('<x-feedback.empty-state title="Kosong" description="Belum tersedia"><x-ui.button>Tambah</x-ui.button></x-feedback.empty-state>');

        $this->assertStringContainsString('Kosong', $html);
        $this->assertStringContainsString('Belum tersedia', $html);
        $this->assertStringContainsString('Tambah', $html);
    }

    public function test_preview_view_renders_all_components_without_vite(): void
    {
        $this->withoutVite();
        $paginator = new LengthAwarePaginator([], 0, 3, 1, ['path' => '/ui-preview']);
        $html = view('ui-preview', compact('paginator'))->render();

        $this->assertStringContainsString('Component Preview SIPANDA', $html);
        $this->assertStringContainsString('data-sipanda-password-toggle', $html);
        $this->assertStringContainsString('id="preview-confirm"', $html);
        $this->assertStringContainsString('Tabel dan pagination', $html);
    }
}
