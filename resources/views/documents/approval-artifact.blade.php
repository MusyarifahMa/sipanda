<x-ui.card class="space-y-3">
    <h2>Bukti persetujuan elektronik</h2>
    @if (!$artifact)
        <p>PDF final tidak tersedia untuk persetujuan sebelum fitur ini diaktifkan.</p>
    @elseif ($artifact->state === \App\Models\ApprovalArtifact::READY)
        <x-ui.status-badge label="Disetujui" />
        <p>PDF final memuat bukti persetujuan dan QR Code verifikasi internal SIPANDA. Berkas pengajuan asli tetap utuh.</p>
        <div class="flex flex-wrap gap-3">
            <a class="text-primary" href="{{ route('approval-artifacts.preview', $artifact->verification_id) }}" target="_blank" rel="noopener noreferrer">Pratinjau PDF final</a>
            @can('download', $artifact)
                <a class="text-primary" href="{{ route('approval-artifacts.download', $artifact->verification_id) }}">Unduh PDF final</a>
            @endcan
            <a class="text-primary" href="{{ route('approval-artifacts.verify', $artifact->verification_id) }}">Verifikasi persetujuan</a>
        </div>
        <p class="text-sm text-text-secondary">Bukti internal, bukan TTE tersertifikasi.</p>
    @elseif ($artifact->state === \App\Models\ApprovalArtifact::FAILED)
        <x-feedback.alert tone="danger">PDF final belum berhasil dibuat. Persetujuan tetap berlaku. Hubungi Administrator untuk mencoba ulang pemrosesan.</x-feedback.alert>
        <p class="text-sm break-all">Referensi pemrosesan: {{ $artifact->verification_id }}</p>
    @else
        <p>PDF final {{ $artifact->state === \App\Models\ApprovalArtifact::PROCESSING ? 'sedang diproses' : 'menunggu pemrosesan otomatis' }}. Persetujuan sudah tercatat.</p>
        @if ($artifact->failure_code)
            <p class="text-sm text-text-secondary">Sistem akan mencoba ulang secara otomatis.</p>
        @endif
        <a class="text-primary" href="{{ route('documents.show', $document->id) }}">Perbarui status PDF final</a>
    @endif
</x-ui.card>
