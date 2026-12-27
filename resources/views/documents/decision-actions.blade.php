@can('review', $document)
    <x-ui.card class="space-y-3">
        <h2>Tindakan keputusan dokumen</h2>
        <p class="text-caption text-text-secondary">Keputusan berlaku untuk pengajuan ini (versi {{ $attachment->version }}). Keputusan sah pertama menjadi hasil pengajuan.</p>
        <div class="flex flex-wrap gap-2">
            @foreach ([
                ['approve', 'Setujui Dokumen', 'primary', false, 'Setujui pengajuan ini?'],
                ['request_revision', 'Minta Revisi', 'secondary', true, 'Kembalikan pengajuan untuk perbaikan?'],
                ['reject', 'Tolak Dokumen', 'danger', true, 'Penolakan bersifat final. Tolak pengajuan ini?'],
                ['review', 'Catat Pemeriksaan', 'ghost', false, 'Catat bahwa pengajuan ini diperiksa?'],
            ] as [$action, $label, $variant, $required, $message])
                <x-ui.button :variant="$variant" :data-modal-open="'confirm-'.$action">{{ $label }}</x-ui.button>
                <x-feedback.confirmation-dialog :id="'confirm-'.$action" :title="$label" :message="$message"
                    :confirm-label="$label" :form-id="'decision-'.$action" :variant="$variant">
                    <form id="decision-{{ $action }}" method="POST" action="{{ route('approvals.decide', ['id' => $document->id, 'action' => $action]) }}" class="mt-3 space-y-2">
                        @csrf
                        <input type="hidden" name="expected_history_id" value="{{ $history->id }}">
                        <x-forms.label :for="'notes-'.$action" :required="$required">Catatan {{ $required ? '(wajib)' : '(opsional)' }}</x-forms.label>
                        <x-forms.textarea name="notes" :id="'notes-'.$action" :value="old('notes')" maxlength="10000" :required="$required" :invalid="$errors->has('notes')" />
                        <x-forms.input-error :messages="$errors->get('notes')" />
                    </form>
                </x-feedback.confirmation-dialog>
            @endforeach
        </div>
    </x-ui.card>
@endcan
