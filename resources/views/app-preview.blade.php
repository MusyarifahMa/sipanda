@extends('layouts.app')

@php
    $navigation = $navigation ?? \App\Support\NavigationPreview::make();
@endphp

@section('title', 'Application Layout Preview')

@section('topbar')
    <x-navigation.topbar
        :name="$navigation['name']"
        :role-label="$navigation['roleLabel']"
        :search-placeholder="$navigation['searchPlaceholder']"
        :notification-url="$navigation['notification']['href']"
        :notification-count="$navigation['notification']['count']"
        :account-url="$navigation['accountUrl']"
        :account-active="$navigation['section'] === 'account'"
        :mobile-drawer="true"
    />
@endsection

@section('sidebar')
    <x-navigation.sidebar
        :name="$navigation['name']"
        :role-label="$navigation['roleLabel']"
        :items="$navigation['items']"
        :notification="$navigation['notification']"
    />
@endsection

@section('mobile-sidebar')
    <div class="px-3 pt-3 lg:hidden">
        <x-navigation.search
            id="mobile-application-search"
            :placeholder="$navigation['searchPlaceholder']"
        />
    </div>
    <x-navigation.sidebar
        :name="$navigation['name']"
        :role-label="$navigation['roleLabel']"
        :items="$navigation['items']"
        :notification="$navigation['notification']"
    />
@endsection

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-control border border-border-light bg-surface px-3 py-2 text-caption">
            <p class="font-medium">Pratinjau Application Layout</p>
            <nav aria-label="Pilih role pratinjau" class="flex flex-wrap gap-3 text-primary">
                @foreach (['administrator' => 'Administrator', 'kepala-cabang' => 'Kepala Cabang', 'pengirim' => 'Pengirim'] as $key => $label)
                    <a href="{{ url('/ui-preview/navigation/'.$key) }}"
                        @if ($navigation['role'] === $key) aria-current="true" @endif
                        @class(['font-semibold underline' => $navigation['role'] === $key, 'hover:underline'])>{{ $label }}</a>
                @endforeach
                <a href="{{ url('/ui-preview/login') }}" class="hover:underline">Login</a>
            </nav>
        </div>

        <header class="space-y-1">
            <h1>{{ $navigation['heading'] }}</h1>
            @if ($navigation['section'] === 'dashboard')
                <p class="text-body text-text-secondary">{{ $navigation['description'] }}</p>
            @endif
        </header>

        @if ($navigation['section'] === 'dashboard')
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($navigation['stats'] as [$label, $value, $icon, $tone])
                    <x-ui.statistic-card :label="$label" :value="$value" :icon="$icon" :tone="$tone" />
                @endforeach
            </div>
        @endif

        <x-ui.card class="space-y-2">
            <h2>{{ $navigation['section'] === 'dashboard' ? 'Area Konten' : $navigation['heading'] }}</h2>
            <p class="text-body text-text-secondary">
                Data simulasi untuk pengujian navigasi SIPANDA. Modul bisnis belum terhubung.
            </p>
            @if ($navigation['role'] === 'administrator')
                <p class="text-caption text-text-secondary">Administrator dan Kepala Cabang dapat mengambil keputusan persetujuan satu tingkat.</p>
            @endif
        </x-ui.card>
    </div>
@endsection
