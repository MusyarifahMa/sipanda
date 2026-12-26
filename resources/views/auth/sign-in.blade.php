@extends('layouts.guest')

@section('title', 'Masuk ke Sistem')

@section('content')
    <div class="space-y-6">
        <header class="space-y-1">
            <h1>Masuk ke Sistem</h1>
            <p class="text-body text-text-secondary">Gunakan email perusahaan untuk mengakses ruang kerja persetujuan dokumen.</p>
        </header>

        @if (session('status'))
            <x-feedback.alert tone="info">{{ session('status') }}</x-feedback.alert>
        @endif

        @if ($errors->any())
            <x-feedback.alert tone="danger" title="Login belum berhasil">
                Periksa kembali informasi login Anda.
            </x-feedback.alert>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <div class="space-y-1">
                <x-forms.label for="email" :required="true">Email Perusahaan</x-forms.label>
                <x-forms.input
                    type="email"
                    name="email"
                    id="email"
                    :value="is_string(old('email')) ? old('email') : ''"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Masukkan email perusahaan"
                    :invalid="$errors->has('email')"
                    :aria-describedby="$errors->has('email') ? 'email-error' : null"
                    required
                />
                <x-forms.input-error id="email-error" :messages="$errors->get('email')" />
            </div>

            <div class="space-y-1">
                <x-forms.label for="password" :required="true">Kata Sandi</x-forms.label>
                <x-forms.password
                    name="password"
                    id="password"
                    placeholder="Masukkan kata sandi"
                    :invalid="$errors->has('password')"
                    :aria-describedby="$errors->has('password') ? 'password-error' : null"
                    required
                />
                <x-forms.input-error id="password-error" :messages="$errors->get('password')" />
            </div>

            <x-ui.button type="submit" class="w-full">Masuk ke Sistem</x-ui.button>
        </form>

        <div class="border-t border-border-light pt-4 text-center text-caption text-text-secondary">
            <p>Akun disediakan oleh Administrator.</p>
        </div>
    </div>
@endsection
