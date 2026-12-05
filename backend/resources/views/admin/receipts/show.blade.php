<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>領収書確認 | メグルメ</title>
</head>
<body>
    <x-admin-header />

    <main>
        <h1>領収書確認・承認可否</h1>

        <p><a href="{{ route('admin.receipts.index') }}">一覧へ戻る</a></p>

        @if (session('error'))
            <p class="error" role="alert">{{ session('error') }}</p>
        @endif

        <dl>
            <dt>提出者</dt>
            <dd>{{ $receipt->user->full_name }}</dd>
            <dt>店舗名</dt>
            <dd>{{ $receipt->restaurant->name }}</dd>
            <dt>金額</dt>
            <dd>{{ number_format($receipt->amount) }}円</dd>
            <dt>日付</dt>
            <dd>{{ $receipt->receipt_date->format('Y/m/d') }}</dd>
            <dt>承認状態</dt>
            <dd>
                @switch($receipt->status)
                    @case(\App\Models\Receipt::STATUS_APPROVED) 承認 @break
                    @case(\App\Models\Receipt::STATUS_REJECTED) 却下 @break
                    @default 未承認
                @endswitch
            </dd>
            @if ($receipt->status === \App\Models\Receipt::STATUS_REJECTED)
                <dt>却下コメント</dt>
                <dd>{!! nl2br(e($receipt->rejection_comment)) !!}</dd>
            @endif
        </dl>

        <h2>レシート・領収書写真</h2>
        @if ($hasImage)
            <img src="{{ route('admin.receipts.image', $receipt) }}" alt="領収書の写真" style="max-width: 100%;">
        @else
            <p>画像を表示できません。</p>
        @endif

        @if ($receipt->status === \App\Models\Receipt::STATUS_PENDING)
            <form id="approve-form" method="POST" action="{{ route('admin.receipts.approve', $receipt) }}">
                @csrf
            </form>

            <form id="reject-form" method="POST" action="{{ route('admin.receipts.reject', $receipt) }}">
                @csrf
                <label for="rejection_comment">却下コメント（却下するときは必須）</label>
                <textarea id="rejection_comment" name="rejection_comment" rows="4" maxlength="500">{{ old('rejection_comment') }}</textarea>
                @error('rejection_comment')
                    <p class="error" role="alert">{{ $message }}</p>
                @enderror
            </form>

            <button type="button" id="open-approve">承認</button>
            <button type="button" id="open-reject">却下</button>

            <dialog id="approve-dialog">
                <p>この領収書を承認します。よろしいですか？</p>
                <button type="button" data-close>キャンセル</button>
                <button type="submit" form="approve-form">承認する</button>
                <button type="button" data-close aria-label="閉じる">×</button>
            </dialog>

            <dialog id="reject-dialog">
                <p>この領収書を却下します。よろしいですか？</p>
                <p id="reject-comment-preview" style="white-space: pre-wrap;"></p>
                <button type="button" data-close>キャンセル</button>
                <button type="submit" form="reject-form">却下する</button>
                <button type="button" data-close aria-label="閉じる">×</button>
            </dialog>

            <script>
                (function () {
                    const approveDialog = document.getElementById('approve-dialog');
                    const rejectDialog = document.getElementById('reject-dialog');
                    const rejectForm = document.getElementById('reject-form');
                    const comment = document.getElementById('rejection_comment');

                    document.getElementById('open-approve').addEventListener('click', () => approveDialog.showModal());

                    document.getElementById('open-reject').addEventListener('click', () => {
                        // コメントが空のときは確認を出さず、サーバー側のエラーメッセージを表示する
                        if (comment.value.trim() === '') {
                            rejectForm.requestSubmit();
                            return;
                        }
                        document.getElementById('reject-comment-preview').textContent = comment.value;
                        rejectDialog.showModal();
                    });

                    document.querySelectorAll('dialog [data-close]').forEach((button) => {
                        button.addEventListener('click', () => button.closest('dialog').close());
                    });
                })();
            </script>
        @endif
    </main>
</body>
</html>
