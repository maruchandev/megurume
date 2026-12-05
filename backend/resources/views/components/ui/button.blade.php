@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])

@php
    $variants = [
        'primary' => 'border-transparent bg-stone-800 text-white hover:bg-stone-950',
        'secondary' => 'border-stone-300 bg-white text-stone-800 hover:bg-stone-100',
        'danger' => 'border-transparent bg-red-800 text-white hover:bg-red-900',
    ];
    $classes = [
        'inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800 disabled:cursor-not-allowed disabled:opacity-50',
        $variants[$variant],
    ];
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
