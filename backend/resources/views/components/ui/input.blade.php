@props(['label', 'error' => null])

@php
    $id = $attributes->get('id');
    $classes = [
        'block min-h-11 w-full rounded-lg border bg-white px-3 py-2 text-base text-stone-900 shadow-xs placeholder:text-stone-500 focus:border-amber-800 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800 read-only:bg-stone-100',
        'border-stone-400' => ! $error,
        'border-red-700' => $error,
    ];
@endphp

<div class="min-w-0 space-y-1.5">
    <label for="{{ $id }}" class="block text-sm font-semibold text-stone-800">{{ $label }}</label>
    <input {{ $attributes->class($classes) }}
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-red-800" role="alert">{{ $error }}</p>
    @endif
</div>
