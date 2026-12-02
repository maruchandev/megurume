{{-- 管理者側の最小ヘッダー。共通ヘッダーが入ったら置き換える --}}
<header>
    <a href="{{ route('home') }}">メグルメ</a>
    <nav>
        <a href="{{ route('admin.receipts.index') }}">領収書提出一覧</a>
    </nav>
    <x-logout-button />
</header>
