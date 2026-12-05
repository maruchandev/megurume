@props(['buttonClass' => null])

<form method="POST" action="{{ route('logout') }}">
    @csrf

    <x-ui.button type="submit" variant="secondary" :class="$buttonClass">ログアウト</x-ui.button>
</form>
