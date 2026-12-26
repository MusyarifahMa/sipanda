@extends('layouts.guest')

@section('title', 'Sesi Aktif')

@section('content')
    <div class="space-y-5">
        <header class="space-y-1">
            <h1>Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="text-body text-text-secondary">{{ auth()->user()->role->label() }}</p>
        </header>

        <x-feedback.alert tone="success" title="Login berhasil">
            Sesi autentikasi aktif. Akses dashboard sesuai role telah aktif. Data dashboard akan diintegrasikan pada tahap berikutnya.
        </x-feedback.alert>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" class="w-full">Keluar</x-ui.button>
        </form>
    </div>
@endsection
