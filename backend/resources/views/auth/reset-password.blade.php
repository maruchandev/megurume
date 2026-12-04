<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>パスワード再設定 | メグルメ</title>
</head>
<body>
    <main>
        <h1>メグルメ</h1>
        <h2>パスワード再設定</h2>

        @if ($token === null)
            <p role="alert">再設定リンクが無効です。管理者に再送をご依頼ください。</p>
        @else
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                @error('token')
                    <p role="alert">{{ $message }}</p>
                @enderror

                <div>
                    <label for="password">新しいパスワード</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" required>
                    @error('password')
                        <p role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation">確認用パスワード</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        autocomplete="new-password" required>
                    @error('password_confirmation')
                        <p role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit">再設定する</button>
            </form>
        @endif

        <a href="{{ route('login') }}">ログイン画面へ</a>
    </main>
</body>
</html>
