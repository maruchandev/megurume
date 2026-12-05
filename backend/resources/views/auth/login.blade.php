<x-layouts.auth title="ログイン" :with-photo="true">
    @if (session('status'))
        <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
    @endif

    @error('password_reset')
        <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
    @enderror

    @error('token')
        <x-ui.alert tone="error">{{ $message }}</x-ui.alert>
    @enderror

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <x-ui.input label="社員ID" id="employee_id" name="employee_id" :value="old('employee_id')"
            maxlength="30" autocomplete="username" :error="$errors->first('employee_id')" required />
        <x-ui.input label="パスワード" type="password" id="password" name="password"
            autocomplete="current-password" :error="$errors->first('password')" required />

        <x-ui.button type="submit" class="mt-2 w-full">ログイン</x-ui.button>
    </form>
</x-layouts.auth>
