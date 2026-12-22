
@extends('layouts.guest')

@section('title', 'Guest Layout Preview')

@section('content')

    <div class="space-y-4">

        <h1>Pratinjau Guest Layout</h1>

        <p class="text-body text-text-secondary">
            Pemeriksaan tampilan layout autentikasi SIPANDA.
        </p>

        <div class="space-y-1">

            <x-forms.label for="preview-name">
                Contoh Input
            </x-forms.label>

            <x-forms.input
                name="preview-name"
                placeholder="Masukkan teks"
            />

        </div>

        <x-ui.button
            class="w-full"
            :disabled="true"
        >
            Contoh Tombol
        </x-ui.button>

    </div>

@endsection
