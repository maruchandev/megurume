@props(['user', 'showMenu' => true])

@php
    $menu = match ($user->role) {
        'employee' => $user->is_initial_setup_completed ? [
            'profile.show' => 'マイページ',
            'receipts.index' => '領収書提出一覧',
        ] : [],
        'admin' => [
            'admin.users.index' => 'ユーザー一覧',
            'admin.receipts.index' => '領収書提出一覧',
        ],
        default => [],
    };
@endphp

<header class="border-b border-stone-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-2.5 px-4 py-3 sm:px-6 lg:px-8">
        <a class="inline-flex min-h-11 items-center gap-2 rounded-lg text-lg font-bold text-amber-900 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-amber-800"
            href="{{ route('home') }}" aria-label="メグルメのホーム">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-amber-100 text-amber-900" aria-hidden="true">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                    stroke-linecap="round" stroke-linejoin="round" focusable="false">
                    <path d="m3 11 9-8 9 8M5 9.5V21h14V9.5M9.5 21v-6h5v6" />
                </svg>
            </span>
            メグルメ
        </a>

        <nav class="ms-auto flex min-w-0 flex-wrap items-center justify-end gap-2" aria-label="メインメニュー">
            @if ($showMenu)
                @foreach ($menu as $routeName => $label)
                    @if (\Illuminate\Support\Facades\Route::has($routeName))
                        <x-ui.button variant="secondary" :href="route($routeName)"
                            :aria-current="request()->routeIs($routeName) ? 'page' : 'false'"
                            class="px-2.5 sm:px-3.5 aria-[current=page]:border-amber-700 aria-[current=page]:bg-amber-50">
                            {{ $label }}
                        </x-ui.button>
                    @else
                        <span class="inline-flex min-h-11 items-center rounded-lg border border-stone-200 bg-stone-100 px-2.5 text-sm font-semibold text-stone-600 sm:px-3.5"
                            aria-disabled="true" title="準備中">{{ $label }}</span>
                    @endif
                @endforeach
            @endif

            <x-logout-button button-class="px-2.5 sm:px-3.5" />
        </nav>
    </div>
</header>
