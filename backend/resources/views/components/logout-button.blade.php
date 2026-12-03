@props(['buttonClass' => null])

<form method="POST" action="{{ route('logout') }}">
    @csrf

    <button type="submit" @class([$buttonClass => $buttonClass !== null])>ログアウト</button>
</form>
