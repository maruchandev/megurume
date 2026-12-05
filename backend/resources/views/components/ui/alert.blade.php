@props(['tone' => 'info'])

@php
    $tones = [
        'info' => 'border-amber-200 bg-amber-50 text-amber-950',
        'success' => 'border-green-300 bg-green-50 text-green-900',
        'error' => 'border-red-300 bg-red-50 text-red-900',
    ];
@endphp

<p role="{{ $tone === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->class(['rounded-lg border px-4 py-3 text-sm leading-relaxed', $tones[$tone]]) }}>
    {{ $slot }}
</p>
