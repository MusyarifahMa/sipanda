@extends('layouts.management')
@section('title', 'Verifikasi Persetujuan')
@section('management')
    @php($snapshot = $history->metadata_snapshot ?? [])
    <header class="space-y-2">
        <a class="text-primary" href="{{ route('documents.show', $history->document_id) }}">Kembali ke detail dokumen</a>
        <h1>Verifikasi persetujuan elektronik</h1>
    </header>
    <x-ui.card class="space-y-4">
        <x-feedback.alert tone="success">Catatan persetujuan dan integritas berkas final terverifikasi pada sistem SIPANDA.</x-feedback.alert>
        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="min-w-0"><dt class="text-text-secondary">Judul dokumen</dt><dd class="break-words">{{ $snapshot['title'] ?? '—' }}</dd></div>
            <div class="min-w-0"><dt class="text-text-secondary">Nomor dokumen</dt><dd class="break-words">{{ $snapshot['document_number'] ?? '—' }}</dd></div>
            <div><dt class="text-text-secondary">Versi yang disetujui</dt><dd>{{ $attachment->version }}</dd></div>
            <div class="min-w-0"><dt class="text-text-secondary">Pemberi persetujuan</dt><dd class="break-words">{{ $history->actor_name_snapshot }} — {{ $history->actor_role_snapshot->label() }}</dd></div>
            <div><dt class="text-text-secondary">Waktu persetujuan</dt><dd>{{ $history->created_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
            <div><dt class="text-text-secondary">PDF final dibuat</dt><dd>{{ $artifact->generated_at->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
        </dl>
        <dl class="space-y-3">
            <div><dt class="text-text-secondary">Referensi</dt><dd class="break-all font-mono text-sm">{{ $artifact->verification_id }}</dd></div>
            <div><dt class="text-text-secondary">SHA256 berkas pengajuan</dt><dd class="break-all font-mono text-sm">{{ $artifact->source_sha256 }}</dd></div>
            <div><dt class="text-text-secondary">SHA256 PDF final</dt><dd class="break-all font-mono text-sm">{{ $artifact->final_sha256 }}</dd></div>
        </dl>
        <p class="text-sm text-text-secondary">Bandingkan SHA256 PDF yang diperoleh dengan nilai PDF final di atas. QR Code saja tidak membuktikan integritas file salinan lain. Bukti ini adalah persetujuan internal, bukan TTE tersertifikasi.</p>
        <div class="flex flex-wrap gap-3">
            <a class="text-primary" href="{{ route('approval-artifacts.preview', $artifact->verification_id) }}" target="_blank" rel="noopener noreferrer">Pratinjau PDF final</a>
            @can('download', $artifact)
                <a class="text-primary" href="{{ route('approval-artifacts.download', $artifact->verification_id) }}">Unduh PDF final</a>
            @endcan
        </div>
    </x-ui.card>
@endsection
