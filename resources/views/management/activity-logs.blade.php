@extends('layouts.management')
@section('title', 'Log Aktivitas')
@section('management')
    <h1>Log Aktivitas</h1>
    <x-ui.card>
        <form method="GET" class="grid gap-3 md:grid-cols-4">
            <x-forms.input name="q" label="Cari" :value="request('q')" />
            <x-forms.select name="activity" label="Jenis">
                <option value="">Semua</option>
                @foreach ($activities as $activity)
                    <option value="{{ $activity }}" @selected(request('activity') === $activity)>{{ $activity }}</option>
                @endforeach
            </x-forms.select>
            <x-forms.input name="from" label="Dari" type="date" :value="request('from')" />
            <x-forms.input name="to" label="Sampai" type="date" :value="request('to')" />
            <x-ui.button type="submit">Terapkan</x-ui.button>
        </form>
    </x-ui.card>
    <x-ui.card>
        @forelse ($logs as $log)
            <div class="border-b border-border py-3 last:border-0">
                <p class="font-medium">{{ $log->activity->label() }}</p>
                <p>{{ $log->description }}</p>
                <p class="text-caption text-text-secondary">{{ $log->actor_name_snapshot ?? 'Sistem' }} · {{ $log->created_at->format('d/m/Y H:i') }}</p>
            </div>
        @empty
            <x-feedback.empty-state title="Tidak ada aktivitas" description="Belum ada log yang sesuai." />
        @endforelse
        {{ $logs->links() }}
    </x-ui.card>
@endsection
