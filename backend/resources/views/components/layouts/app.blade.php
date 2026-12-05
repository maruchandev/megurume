@props(['title', 'showMenu' => true, 'showHeader' => true])

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | メグルメ</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.3.5/dist/index.global.js"
        integrity="sha384-t+qLIxS5zM/KF99/doWY+dxTsavdvgayaZt8A9ntLsUjEkiXzYl5M3Ij8zVFPL9j"
        crossorigin="anonymous"></script>
    @stack('styles')
</head>
<body class="min-h-dvh bg-[#faf8f4] font-sans text-stone-900 antialiased">
    @auth
        @if ($showHeader)
            <x-header :user="auth()->user()" :show-menu="$showMenu" />
        @endif
    @endauth

    {{ $slot }}
    @stack('scripts')
</body>
</html>
