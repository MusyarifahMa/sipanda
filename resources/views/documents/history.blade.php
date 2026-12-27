<x-ui.card class="space-y-3">
    <h2>Riwayat persetujuan</h2>
    @foreach ($histories as $event)
        <div class="space-y-1 border-b border-border py-2 break-words">
            <div class="flex flex-wrap justify-between gap-2">
                <p class="font-medium">{{ $event->action->label() }}</p>
                <span class="text-caption text-text-secondary">{{ $event->created_at?->format('d/m/Y H:i') }}</span>
            </div>
            <p class="text-caption">{{ $event->actor_name_snapshot }} — {{ $event->actor_role_snapshot->label() }}</p>
            @if ($event->notes !== null)
                <p class="whitespace-pre-wrap rounded-control bg-sidebar px-3 py-2 text-body">{{ $event->notes }}</p>
            @endif
        </div>
    @endforeach
    <x-tables.pagination :paginator="$histories" />
</x-ui.card>
