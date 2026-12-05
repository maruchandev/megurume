<x-layouts.app title="ユーザー登録" :show-menu="false">
    <main class="mx-auto max-w-3xl space-y-5 px-4 py-8 sm:px-6 sm:py-12">
        <header>
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">ユーザー登録</h1>
        </header>

        <x-ui.panel>
            <form method="POST" action="{{ route('initial-setup.update') }}" class="space-y-7" novalidate>
                @csrf
                @method('PUT')

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input label="氏名" id="full_name" :value="$user->full_name" readonly />
                    <x-ui.input label="フリガナ" id="full_name_kana" name="full_name_kana"
                        :value="old('full_name_kana', $user->full_name_kana)" maxlength="100"
                        :error="$errors->first('full_name_kana')" required />

                    <x-ui.input label="社員ID" id="employee_id" :value="$user->employee_id" readonly />
                    <x-ui.input label="メールアドレス" id="email" :value="$user->email" readonly />

                    <x-ui.input label="電話番号" type="tel" id="phone_number" name="phone_number"
                        :value="old('phone_number', $user->phone_number)" maxlength="20" autocomplete="tel"
                        :error="$errors->first('phone_number')" required />
                    <x-ui.input label="ユーザー名" id="username" name="username"
                        :value="old('username', $user->username)" maxlength="50" autocomplete="nickname"
                        :error="$errors->first('username')" required />
                </div>

                <fieldset class="grid gap-5 border-t border-stone-200 pt-4 sm:grid-cols-2">
                    <legend class="pr-3 font-semibold">パスワードの設定</legend>
                    <x-ui.input label="パスワード" type="password" id="password" name="password"
                        autocomplete="new-password" :error="$errors->first('password')" required />
                    <x-ui.input label="パスワード（確認用）" type="password" id="password_confirmation"
                        name="password_confirmation" autocomplete="new-password"
                        :error="$errors->first('password_confirmation')" required />
                </fieldset>

                <div class="flex justify-end border-t border-stone-200 pt-5">
                    <x-ui.button type="submit" class="w-full sm:w-auto">登録</x-ui.button>
                </div>
            </form>
        </x-ui.panel>
    </main>
</x-layouts.app>
