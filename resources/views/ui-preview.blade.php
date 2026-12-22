<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Component Preview — SIPANDA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="mx-auto max-w-6xl space-y-6 p-4 lg:p-6">
        <header>
            <h1>Component Preview SIPANDA</h1>
            <p class="mt-1 text-text-secondary">Pengujian lokal komponen UI. Seluruh data di halaman ini adalah contoh.</p>
        </header>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-ui.statistic-card label="Total contoh" value="128" icon="files" description="Data simulasi" />
            <x-ui.statistic-card label="Contoh peringatan" value="12" tone="warning" icon="clock" />
            <x-ui.statistic-card label="Contoh informasi" value="8" tone="info" icon="file-check" />
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card class="space-y-4">
                <h2>Button dan ikon</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button icon="plus">Tambah</x-ui.button>
                    <x-ui.button variant="secondary" icon="download">Unduh</x-ui.button>
                    <x-ui.button variant="danger">Hapus</x-ui.button>
                    <x-ui.button variant="ghost">Batal</x-ui.button>
                    <x-ui.button :disabled="true">Nonaktif</x-ui.button>
                    <x-ui.icon-button name="search" label="Cari contoh" />
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <x-ui.icon name="search" size="sm" />
                    <x-ui.icon name="search" size="md" />
                    <x-ui.icon name="search" size="lg" />
                </div>
                <h3>Status visual</h3>
                <div class="flex flex-wrap gap-2">
                    <x-ui.status-badge label="Success" tone="success" icon="circle-check" />
                    <x-ui.status-badge label="Warning" tone="warning" icon="clock" />
                    <x-ui.status-badge label="Danger" tone="danger" icon="circle-x" />
                    <x-ui.badge tone="info">Info</x-ui.badge>
                    <x-ui.badge>Neutral</x-ui.badge>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" data-modal-open="preview-modal">Buka modal</x-ui.button>
                    <x-ui.button variant="danger" data-modal-open="preview-confirm">Buka konfirmasi</x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card class="space-y-4">
                <h2>Form controls</h2>
                <div class="space-y-1">
                    <x-forms.label for="sample-name" :required="true">Nama</x-forms.label>
                    <x-forms.input name="sample-name" placeholder="Masukkan nama" required />
                </div>
                <div class="space-y-1">
                    <x-forms.label for="sample-password">Kata sandi</x-forms.label>
                    <x-forms.password name="sample-password" placeholder="Ketik kata sandi contoh" autocomplete="off" />
                </div>
                <div class="space-y-1">
                    <x-forms.label for="sample-category">Kategori</x-forms.label>
                    <x-forms.select name="sample-category" :options="['a' => 'Operasional', 'b' => 'Administrasi']" placeholder="Pilih kategori" />
                </div>
                <div class="space-y-1">
                    <x-forms.label for="sample-notes">Catatan</x-forms.label>
                    <x-forms.textarea name="sample-notes" placeholder="Tulis catatan" />
                </div>
                <div class="space-y-1">
                    <x-forms.label for="sample-email">Email (contoh error)</x-forms.label>
                    <x-forms.input name="sample-email" type="email" :invalid="true" aria-describedby="sample-email-error" />
                    <x-forms.input-error id="sample-email-error" :messages="['Contoh: alamat email belum diisi.']" />
                </div>
                <x-forms.checkbox name="sample-remember" :checked="true">Ingat saya (contoh)</x-forms.checkbox>
            </x-ui.card>
        </div>

        <x-ui.card class="space-y-4">
            <h2>Alert</h2>
            <x-feedback.alert tone="success">Contoh informasi berhasil.</x-feedback.alert>
            <x-feedback.alert tone="warning">Contoh peringatan.</x-feedback.alert>
            <x-feedback.alert tone="danger" title="Contoh kesalahan">Periksa kembali input.</x-feedback.alert>
            <x-feedback.alert>Contoh pemberitahuan.</x-feedback.alert>
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <h2>Tabel dan pagination</h2>
            <x-tables.table caption="Daftar dokumen contoh">
                <x-slot:head>
                    <tr>
                        <th scope="col">Dokumen</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Status contoh</th>
                    </tr>
                </x-slot:head>
                @forelse ($paginator as $row)
                    <tr>
                        <td class="font-medium">{{ $row['name'] }}</td>
                        <td>{{ $row['category'] }}</td>
                        <td><x-ui.status-badge :label="$row['label']" :tone="$row['tone']" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3">Tidak ada contoh pada halaman ini.</td></tr>
                @endforelse
            </x-tables.table>
            <x-tables.pagination :paginator="$paginator" />
        </x-ui.card>

        <x-ui.card>
            <x-feedback.empty-state title="Belum ada contoh" description="Tampilan saat daftar kosong." />
        </x-ui.card>
    </main>

    <x-feedback.modal id="preview-modal" title="Contoh modal" description="Tidak menyimpan data.">
        <p>Gunakan Escape atau tombol tutup untuk kembali.</p>
        <x-slot:footer>
            <x-ui.button variant="secondary" data-modal-close autofocus>Tutup</x-ui.button>
        </x-slot:footer>
    </x-feedback.modal>

    {{-- Native dialog form closes locally; no request is sent. --}}
    <x-feedback.confirmation-dialog id="preview-confirm" title="Contoh konfirmasi"
        message="Ini simulasi konfirmasi tanpa melakukan penghapusan." form-id="preview-confirm-form">
        <form method="dialog" id="preview-confirm-form"></form>
    </x-feedback.confirmation-dialog>
</body>
</html>
