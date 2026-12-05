@props(['title', 'withPhoto' => false])

<x-layouts.app :title="$title" :show-header="false">
    <main class="mx-auto flex min-h-dvh max-w-6xl items-center justify-center px-4 py-8 sm:px-8 sm:py-12">
        <div @class([
            'grid w-full overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm',
            'max-w-5xl md:grid-cols-2' => $withPhoto,
            'max-w-lg' => ! $withPhoto,
        ])>
            @if ($withPhoto)
                <picture class="hidden min-h-full bg-amber-100 md:block">
                    <img src="{{ asset('images/login-lunch.webp') }}" alt=""
                        width="1000" height="1250" class="h-full w-full object-cover">
                </picture>
            @endif

            <div class="flex flex-col justify-center px-6 py-9 sm:px-10 sm:py-12">
                <div class="mb-8 space-y-3">
                    <p class="text-xl font-bold text-amber-900">メグルメ</p>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $title }}</h1>
                </div>
                <div class="space-y-5">{{ $slot }}</div>
            </div>
        </div>
    </main>
</x-layouts.app>
