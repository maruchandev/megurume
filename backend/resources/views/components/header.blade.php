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

    $itemClass = 'inline-flex min-h-11 items-center justify-center rounded-lg border border-stone-300 bg-white px-2.5 py-2 text-sm font-semibold sm:px-3.5';
    $interactiveClass = 'hover:border-amber-700 hover:bg-amber-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800 aria-[current=page]:border-amber-700 aria-[current=page]:bg-amber-50';
@endphp

<header class="flex min-h-18 flex-wrap items-center justify-between gap-x-4 gap-y-2.5 border-b border-stone-200 bg-stone-50 px-3 py-2.5 sm:px-6 lg:px-8">
    <a class="{{ $itemClass }} {{ $interactiveClass }} size-12 shrink-0 p-0"
        href="{{ route('home') }}" aria-label="メグルメのホーム">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="m3 11 9-8 9 8M5 9.5V21h14V9.5M9.5 21v-6h5v6" />
        </svg>
    </a>

    <nav class="ms-auto flex min-w-0 flex-wrap items-center justify-end gap-2" aria-label="メインメニュー">
        @if ($showMenu)
            @foreach ($menu as $routeName => $label)
                @if (\Illuminate\Support\Facades\Route::has($routeName))
                    <a class="{{ $itemClass }} {{ $interactiveClass }}" href="{{ route($routeName) }}"
                        @if (request()->routeIs($routeName)) aria-current="page" @endif>
                        {{ $label }}
                    </a>
                @else
                    <span class="{{ $itemClass }} aria-disabled:bg-stone-100 aria-disabled:text-stone-600"
                        aria-disabled="true" title="準備中">{{ $label }}</span>
                @endif
            @endforeach
        @endif

        <x-logout-button :button-class="$itemClass.' '.$interactiveClass.' cursor-pointer'" />
    </nav>
</header>
