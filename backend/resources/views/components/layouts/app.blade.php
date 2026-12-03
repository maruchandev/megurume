@props(['title', 'showMenu' => true])

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | メグルメ</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @stack('styles')
</head>
<body class="bg-white text-stone-900">
    @auth
        <x-header :user="auth()->user()" :show-menu="$showMenu" />
    @endauth

    {{ $slot }}
    @stack('scripts')
</body>
</html>
