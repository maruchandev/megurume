@props(['title'])

<x-layouts.app :title="$title" :show-header="false">
    <main class="mx-auto max-w-md px-4 py-10 sm:py-20">
        <p class="mb-3 text-sm font-semibold text-stone-700">メグルメ</p>
        <x-ui.panel>
            <h1 class="mb-5 border-b border-stone-200 pb-4 text-xl font-semibold">{{ $title }}</h1>
            <div class="space-y-5">{{ $slot }}</div>
        </x-ui.panel>
    </main>
</x-layouts.app>
