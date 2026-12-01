<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ログイン確認 | メグルメ</title>
</head>
<body>
    <header>
        <a href="{{ route('home') }}">メグルメ</a>
        <x-logout-button />
    </header>

    <main>
        <h1>{{ $message }}</h1>
        <pre>{{ $user->toJson(JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
    </main>
</body>
</html>
