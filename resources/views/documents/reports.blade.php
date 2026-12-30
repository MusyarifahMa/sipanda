@extends('layouts.management')
@section('title', 'Laporan Dokumen')
@section('management')
    <div class="flex items-center justify-between gap-3">
        <h1>Laporan Dokumen</h1>
        <a class="rounded-control bg-primary px-4 py-2 text-white" href="{{ route('documents.reports.export', request()->query()) }}">Ekspor CSV</a>
    </div>
    <x-ui.card>
        <form method="GET" class="grid gap-3 md:grid-cols-4">
            <x-forms.select name="status" label="Status">
                <option value="">Semua</option>
                @foreach (\App\Enums\DocumentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-forms.select>
            <x-forms.select name="category_id" label="Kategori">
                <option value="">Semua</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </x-forms.select>
            <x-forms.input name="from" label="Dari" type="date" :value="request('from')" />
            <x-forms.input name="to" label="Sampai" type="date" :value="request('to')" />
            <x-ui.button type="submit">Terapkan</x-ui.button>
        </form>
    </x-ui.card>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach (\App\Enums\DocumentStatus::cases() as $status)
            <x-ui.statistic-card :label="$status->label()" :value="(int) ($summary[$status->value] ?? 0)" />
        @endforeach
    </div>
    <x-ui.card>
        @forelse ($rows as $document)
            <div class="border-b border-border py-3 last:border-0">
                <a class="font-medium text-primary" href="{{ route('documents.show', $document->id) }}">{{ $document->title ?? 'Dokumen #'.$document->id }}</a>
                <p class="text-caption text-text-secondary">{{ $document->document_number }} · {{ $document->category?->name }} · {{ $document->owner?->name }}</p>
            </div>
        @empty
            <x-feedback.empty-state title="Tidak ada laporan" description="Tidak ada dokumen untuk filter yang dipilih." />
        @endforelse
        {{ $rows->links() }}
    </x-ui.card>
@endsection
