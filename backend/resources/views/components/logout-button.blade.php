<form method="POST" action="{{ route('logout') }}">
    @csrf

    <x-ui.button type="submit" variant="secondary">ログアウト</x-ui.button>
</form>
