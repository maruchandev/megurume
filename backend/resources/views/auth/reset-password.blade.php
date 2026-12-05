<x-layouts.auth title="パスワード再設定">
    @if ($token === null)
        <x-ui.alert tone="error">再設定リンクが無効です。管理者に再送をご依頼ください。</x-ui.alert>
    @else
        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            @error('token')
                <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
            @enderror

            <x-ui.input label="新しいパスワード" type="password" id="password" name="password"
                autocomplete="new-password" :error="$errors->first('password')" required />
            <x-ui.input label="確認用パスワード" type="password" id="password_confirmation"
                name="password_confirmation" autocomplete="new-password"
                :error="$errors->first('password_confirmation')" required />

            <x-ui.button type="submit" class="w-full">再設定する</x-ui.button>
        </form>
    @endif

    <x-ui.button variant="secondary" :href="route('login')" class="w-full">ログイン画面へ</x-ui.button>
</x-layouts.auth>
