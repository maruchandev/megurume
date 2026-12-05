<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ログイン | メグルメ</title>

</head>
<body>
    <main>
        <h1>メグルメ</h1>
        <h2>ログイン</h2>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        @error('password_reset')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        @error('token')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ url('/login') }}">
            @csrf

            <label for="employee_id">社員ID</label>
            <input
                type="text"
                id="employee_id"
                name="employee_id"
                value="{{ old('employee_id') }}"
                maxlength="30"
                autocomplete="username"
                required
            >

            @error('employee_id')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">パスワード</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

            @error('password')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror

            <button type="submit">ログイン</button>
        </form>
    </main>
</body>
</html>
