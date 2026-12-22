@props(['messages' => []])

@if (count((array) $messages))
    <ul {{ $attributes->class('space-y-1 text-caption text-danger') }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
