@props(['user'])

<header>
    <a href="{{ route('home') }}">メグルメ</a>
    <span>{{ $user->full_name }}</span>
    <x-logout-button />
</header>
