@props([
    'id',
    'title' => 'Konfirmasi tindakan',
    'message',
    'confirmLabel' => 'Konfirmasi',
    'cancelLabel' => 'Batal',
    'formId',
    'variant' => 'danger',
])

<x-feedback.modal :id="$id" :title="$title" size="sm" {{ $attributes }}>
    <p class="text-body text-text-secondary">{{ $message }}</p>
    {{ $slot }}
    <x-slot:footer>
        <x-ui.button variant="secondary" data-modal-close autofocus>{{ $cancelLabel }}</x-ui.button>
        <x-ui.button type="submit" :variant="$variant" :form="$formId">{{ $confirmLabel }}</x-ui.button>
    </x-slot:footer>
</x-feedback.modal>
