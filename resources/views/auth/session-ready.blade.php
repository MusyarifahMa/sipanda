@extends('layouts.app')

@section('title', 'Dashboard '.$navigation['roleLabel'])

@section('topbar')
    <x-navigation.topbar
        :name="$navigation['name']"
        :role-label="$navigation['roleLabel']"
        :show-search="false"
        :logout-url="$navigation['logoutUrl']"
        :mobile-drawer="true"
    />
@endsection

@section('sidebar')
    <x-navigation.sidebar
        :name="$navigation['name']"
        :role-label="$navigation['roleLabel']"
        :items="$navigation['items']"
    />
@endsection

@section('mobile-sidebar')
    <x-navigation.sidebar
        :name="$navigation['name']"
        :role-label="$navigation['roleLabel']"
        :items="$navigation['items']"
    />
@endsection

@section('content')
    <div class="space-y-6">
        <header class="space-y-1">
            <h1>Dashboard {{ $navigation['roleLabel'] }}</h1>
            <p class="text-body text-text-secondary">Selamat datang, {{ $navigation['name'] }}.</p>
        </header>

        <x-ui.card class="space-y-2">
            <h2>Sesi Aktif</h2>
            <p class="text-body text-text-secondary">Anda telah masuk ke sistem. Modul kerja dan ringkasan dashboard akan tersedia pada tahap pengembangan berikutnya.</p>
        </x-ui.card>
    </div>
@endsection
