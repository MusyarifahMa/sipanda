@extends('layouts.management')
@section('title', $notification->title)
@section('management')
    <h1>{{ $notification->title }}</h1>
    <x-ui.card class="space-y-3">
        <p>{{ $notification->message }}</p>
        <p class="text-caption text-text-secondary">{{ $notification->created_at->format('d/m/Y H:i') }}</p>
        <a class="text-primary" href="{{ route('documents.show', $history->document_id) }}">Buka dokumen terkait</a>
    </x-ui.card>
@endsection
