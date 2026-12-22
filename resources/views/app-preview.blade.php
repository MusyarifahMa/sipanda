
@extends('layouts.app')

@section('title', 'Application Layout Preview')

@section('topbar')

    <div class="flex h-full items-center">

        <div class="flex shrink-0 items-center gap-3 px-4 lg:w-sidebar-width">

            <div class="flex size-9 items-center justify-center rounded-control bg-primary">
                <x-ui.icon
                    name="shield-check"
                    class="text-white"
                />
            </div>

            <div>
                <p class="font-semibold text-text-primary">
                    e-Approval
                </p>

                <p class="text-caption text-text-secondary">
                    Datel Cilacap
                </p>
            </div>

        </div>

        <div class="ml-auto px-4 text-caption text-text-secondary">
            Application Layout Preview
        </div>

    </div>

@endsection

@section('sidebar')

    <div class="space-y-4 p-4">

        <p class="text-caption font-semibold text-text-secondary">
            MENU SIPANDA
        </p>

        <div class="flex items-center gap-3 rounded-control bg-primary px-3 py-2 text-white">

            <x-ui.icon name="layout-dashboard" />

            <span class="font-medium">Dashboard</span>

        </div>

        <div class="flex items-center gap-3 px-3 py-2 text-text-secondary">

            <x-ui.icon name="file-text" />

            <span>Dokumen</span>

        </div>

    </div>

@endsection

@section('content')

    <div class="space-y-6">

        <header class="space-y-1">

            <h1>Pratinjau Application Layout</h1>

            <p class="text-body text-text-secondary">
                Pengujian struktur layout utama SIPANDA dengan data simulasi.
            </p>

        </header>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

            <x-ui.statistic-card
                label="Total Dokumen"
                value="128"
                icon="files"
                tone="success"
            />

            <x-ui.statistic-card
                label="Menunggu Persetujuan"
                value="12"
                icon="clock"
                tone="warning"
            />

            <x-ui.statistic-card
                label="Dokumen Disetujui"
                value="96"
                icon="circle-check"
                tone="info"
            />

        </div>

        <x-ui.card class="space-y-3">

            <h2>Area Konten</h2>

            <p class="text-body text-text-secondary">
                Konten halaman Administrator, Kepala Cabang,
                dan Pengirim akan ditampilkan melalui layout ini.
            </p>

        </x-ui.card>

    </div>

@endsection
