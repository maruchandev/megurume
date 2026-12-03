<x-layouts.app title="ユーザー登録" :show-menu="false">
    <main class="mx-auto max-w-xl space-y-5 px-4 py-6">
        <h1 class="text-xl font-semibold">ユーザー登録</h1>

        <form
            class="space-y-4 [&_input]:block [&_input]:w-full [&_input]:rounded-md [&_input]:border [&_input]:border-stone-300 [&_input]:px-3 [&_input]:py-2 [&_input[readonly]]:bg-stone-100"
            method="POST"
            action="{{ route('initial-setup.update') }}"
            novalidate
        >
            @csrf
            @method('PUT')

            <div>
                <label for="full_name">氏名</label>
                <input
                    id="full_name"
                    value="{{ $user->full_name }}"
                    readonly
                >
            </div>

            <div>
                <label for="full_name_kana">フリガナ</label>
                <input
                    id="full_name_kana"
                    name="full_name_kana"
                    value="{{ old('full_name_kana', $user->full_name_kana) }}"
                    maxlength="100"
                    required
                >
            </div>

            <div>
                <label for="employee_id">社員ID</label>
                <input
                    id="employee_id"
                    value="{{ $user->employee_id }}"
                    readonly
                >
            </div>

            <div>
                <label for="email">メールアドレス</label>
                <input
                    id="email"
                    value="{{ $user->email }}"
                    readonly
                >
            </div>

            <div>
                <label for="phone_number">電話番号</label>
                <input
                    type="tel"
                    id="phone_number"
                    name="phone_number"
                    value="{{ old('phone_number', $user->phone_number) }}"
                    maxlength="20"
                    required
                >
            </div>

            <div>
                <label for="username">ユーザー名</label>
                <input
                    id="username"
                    name="username"
                    value="{{ old('username', $user->username) }}"
                    maxlength="50"
                    required
                >
            </div>

            <div>
                <label for="password">パスワード</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div>
                <label for="password_confirmation">
                    パスワード（確認用）
                </label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                >
            </div>

            @if ($errors->any())
                <div class="error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <button class="cursor-pointer rounded-lg bg-stone-900 px-4 py-2 font-semibold text-white hover:bg-stone-700"
                type="submit">登録</button>
        </form>
    </main>
</x-layouts.app>
