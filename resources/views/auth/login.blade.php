@extends('layouts.guest')

@section('title', 'Masuk ke Sistem')

@section('content')
    @php
        // This view is served only from the local preview route in this batch.
        $validation = $validation ?? [];
        $identityValue = $identityValue ?? '';
    @endphp

    <div class="space-y-6">
        <header class="space-y-1">
            <h1>Masuk ke Sistem</h1>
            <p class="text-body text-text-secondary">
                Gunakan email perusahaan atau NIK pegawai Datel Cilacap untuk mengakses ruang kerja persetujuan dokumen.
            </p>
        </header>

        @if ($validation !== [])
            <x-feedback.alert tone="danger" title="Periksa kembali isian Anda">
                Lengkapi informasi yang diperlukan untuk masuk.
            </x-feedback.alert>
        @endif

        {{-- method="dialog" deliberately performs no network submission outside a dialog. --}}
        <form method="dialog" data-sipanda-preview-login class="space-y-4">
            <div class="space-y-1">
                <x-forms.label for="identity" :required="true">Email Perusahaan atau NIK</x-forms.label>
                <x-forms.input
                    name="identity"
                    id="identity"
                    type="text"
                    :value="$identityValue"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="nama@telkom.co.id atau 940218"
                    :invalid="isset($validation['identity'])"
                    :aria-describedby="isset($validation['identity']) ? 'identity-error' : null"
                    required
                />
                <x-forms.input-error id="identity-error" :messages="$validation['identity'] ?? []" />
            </div>

            <div class="space-y-1">
                <div class="flex flex-wrap items-center justify-between gap-1">
                    <x-forms.label for="password" :required="true">Kata Sandi</x-forms.label>
                    <button type="button" disabled class="text-caption font-medium text-text-muted" title="Pemulihan kata sandi belum tersedia">Lupa kata sandi?</button>
                </div>
                <x-forms.password
                    name="password"
                    id="password"
                    placeholder="Masukkan kata sandi"
                    :invalid="isset($validation['password'])"
                    :aria-describedby="isset($validation['password']) ? 'password-error' : null"
                    required
                />
                <x-forms.input-error id="password-error" :messages="$validation['password'] ?? []" />
            </div>

            <x-forms.checkbox name="remember">Ingat perangkat ini</x-forms.checkbox>

            <x-ui.button type="submit" class="w-full">Masuk ke Sistem</x-ui.button>
            <p data-sipanda-login-status role="status" hidden class="text-caption text-text-secondary">
                Ini hanya pratinjau. Tidak ada kredensial yang dikirim atau disimpan.
            </p>
        </form>

        <div class="border-t border-border-light pt-4 text-center text-caption text-text-secondary">
            <p>Akun disediakan oleh Administrator.</p>
            <p class="mt-1">Pratinjau antarmuka — gunakan data contoh.</p>
        </div>
    </div>
@endsection
