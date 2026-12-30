@extends('layouts.management')
@section('title', $target ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('management')
    @php($roles = collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($role) => [$role->value => $role->label()])->all())
    <header class="space-y-3">
        <a class="inline-flex items-center gap-2 text-caption font-medium text-primary hover:underline" href="{{ route('management.users.index') }}">
            <x-ui.icon name="arrow-left" size="sm" />
            Kembali ke Manajemen Pengguna
        </a>
        <div>
            <h1>{{ $target ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h1>
            @if ($target)
                <p class="mt-1 text-body text-text-secondary">Perbarui informasi akun dan keamanan pengguna.</p>
            @endif
        </div>
    </header>
    <form method="POST" action="{{ $target ? route('management.users.update', $target->id) : route('management.users.store') }}" class="mx-auto max-w-3xl space-y-5">
        @csrf
        @if ($target) @method('PATCH') @endif
        <x-ui.card class="space-y-5">
            <div>
                <h2>Informasi Pengguna</h2>
                @if ($target)
                    <p class="mt-1 text-caption text-text-secondary">Role: {{ \App\Services\Auth\AccountAccess::role($target)?->label() ?? 'Belum ditetapkan' }} · Status: {{ $target->is_active ? 'Aktif' : 'Tidak Aktif' }}</p>
                @endif
            </div>
            <div><x-forms.label for="name" required>Nama lengkap</x-forms.label><x-forms.input name="name" :value="old('name', $target?->name)" maxlength="255" required :invalid="$errors->has('name')" /><x-forms.input-error :messages="$errors->get('name')" /></div>
            <div><x-forms.label for="email" required>Email perusahaan</x-forms.label><x-forms.input name="email" type="email" :value="old('email', $target?->email)" maxlength="255" required :invalid="$errors->has('email')" /><x-forms.input-error :messages="$errors->get('email')" /></div>
            @unless ($target)
                <div><x-forms.label for="role" required>Role</x-forms.label><x-forms.select name="role" :options="$roles" :selected="old('role')" placeholder="Pilih role" required :invalid="$errors->has('role')" /></div>
            @endunless
        </x-ui.card>
        @if ($target)
            <x-ui.card class="space-y-5">
                <div>
                    <h2>Ubah Password</h2>
                    <p class="mt-1 text-caption text-text-secondary">Kosongkan bagian ini jika tidak ingin mengubah password pengguna.</p>
                </div>
                <div>
                    <x-forms.label for="password">Password Baru</x-forms.label>
                    <x-forms.password name="password" autocomplete="new-password" minlength="12" maxlength="72" :invalid="$errors->has('password')" />
                    <p class="mt-1 text-caption text-text-secondary">Gunakan minimal 12 karakter.</p>
                    <x-forms.input-error :messages="$errors->get('password')" />
                </div>
                <div>
                    <x-forms.label for="password_confirmation">Konfirmasi Password Baru</x-forms.label>
                    <x-forms.password name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" :invalid="$errors->has('password_confirmation')" />
                    <x-forms.input-error :messages="$errors->get('password_confirmation')" />
                </div>
            </x-ui.card>
        @else
            <x-ui.card class="space-y-5">
                <h2>Kata Sandi</h2>
                <div><x-forms.label for="password" required>Password Baru</x-forms.label><x-forms.password name="password" autocomplete="new-password" minlength="12" required :invalid="$errors->has('password')" /><x-forms.input-error :messages="$errors->get('password')" /></div>
                <div><x-forms.label for="password_confirmation" required>Konfirmasi Password Baru</x-forms.label><x-forms.password name="password_confirmation" autocomplete="new-password" required /></div>
            </x-ui.card>
        @endif
        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('management.users.index') }}" class="inline-flex min-h-control-height items-center rounded-control border border-border bg-surface px-4 py-2 text-body font-medium hover:bg-sidebar">Batal</a>
            <x-ui.button type="submit" data-double-submit>Simpan Perubahan</x-ui.button>
        </div>
    </form>
    @if ($target && auth()->user()->can('assignRole', $target))
        <x-ui.card class="max-w-3xl space-y-3">
            <h2>Role pengguna</h2>
            <form method="POST" action="{{ route('management.users.role', $target->id) }}" class="space-y-3">
                @csrf
                <x-forms.label for="assigned-role" required>Role baru</x-forms.label>
                <x-forms.select id="assigned-role" name="role" :options="$roles" :selected="\App\Services\Auth\AccountAccess::role($target)?->value" placeholder="Pilih role" required />
                <x-ui.button type="submit" variant="secondary">Ubah Role</x-ui.button>
            </form>
            <p class="text-caption text-text-secondary">Perubahan role pemilik dokumen belum tersedia. Gunakan tindakan khusus untuk pergantian Kepala Cabang aktif.</p>
        </x-ui.card>
    @endif
    @if ($target && $target->is_active && auth()->user()->can('deactivate', $target) && \App\Services\Auth\AccountAccess::role($target) !== \App\Enums\UserRole::KepalaCabang)
        <x-ui.card class="max-w-3xl">
            <form method="POST" id="deactivate-user" action="{{ route('management.users.deactivate', $target->id) }}">@csrf</form>
            <x-ui.button variant="danger" data-modal-open="confirm-deactivate-user">Nonaktifkan Pengguna</x-ui.button>
            <x-feedback.confirmation-dialog id="confirm-deactivate-user" title="Nonaktifkan pengguna?" message="Akun tidak dapat login; riwayat tetap tersimpan." confirm-label="Nonaktifkan" form-id="deactivate-user" />
        </x-ui.card>
    @endif
    @if ($target && $target->is_active && auth()->user()->can('deactivate', $target) && \App\Services\Auth\AccountAccess::role($target) === \App\Enums\UserRole::KepalaCabang)
        <x-ui.card class="max-w-3xl space-y-3">
            <h2>Pergantian Kepala Cabang</h2>
            @if (!empty($replacements))
                <form method="POST" id="transfer-head" action="{{ route('management.users.transfer-head', $target->id) }}" class="space-y-3">
                    @csrf
                    <x-forms.label for="replacement_id" required>Pengganti aktif</x-forms.label>
                    <x-forms.select name="replacement_id" :options="$replacements" :selected="old('replacement_id')" placeholder="Pilih pengganti" required />
                </form>
                <x-ui.button data-modal-open="confirm-transfer-head">Ganti Kepala Cabang</x-ui.button>
                <x-feedback.confirmation-dialog id="confirm-transfer-head" title="Ganti Kepala Cabang aktif?" message="Akun lama dinonaktifkan, role dan riwayatnya tetap tersimpan." confirm-label="Ganti" form-id="transfer-head" />
            @else
                <p>Tidak ada pengganti yang memenuhi syarat.</p>
            @endif
        </x-ui.card>
    @endif
@endsection
