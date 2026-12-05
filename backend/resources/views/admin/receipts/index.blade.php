<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>領収書提出一覧 | メグルメ</title>
</head>
<body>
    <x-admin-header />

    <main>
        <h1>領収書提出一覧</h1>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul class="error" role="alert">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <form method="GET" action="{{ route('admin.receipts.index') }}">
            <label for="date_from">日付（開始）</label>
            <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? request('date_from') }}">

            <label for="date_to">日付（終了）</label>
            <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? request('date_to') }}">

            <label for="status">承認状態</label>
            <select id="status" name="status">
                <option value="">すべて</option>
                @foreach ([\App\Models\Receipt::STATUS_PENDING => '未承認', \App\Models\Receipt::STATUS_APPROVED => '承認', \App\Models\Receipt::STATUS_REJECTED => '却下'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit">絞り込む</button>
        </form>

        @if ($receipts->isEmpty())
            <p>該当する領収書はありません。</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>提出者</th>
                        <th>支払日</th>
                        <th>承認状態</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($receipts as $receipt)
                        <tr>
                            {{-- 削除済みの提出者も、削除前の氏名をそのまま表示する --}}
                            <td>{{ $receipt->user->full_name }}</td>
                            <td>{{ $receipt->receipt_date->format('Y/m/d') }}</td>
                            <td>
                                @switch($receipt->status)
                                    @case(\App\Models\Receipt::STATUS_APPROVED) 承認 @break
                                    @case(\App\Models\Receipt::STATUS_REJECTED) 却下 @break
                                    @default 未承認
                                @endswitch
                            </td>
                            <td><a href="{{ route('admin.receipts.show', $receipt) }}">確認</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $receipts->links() }}
        @endif
    </main>
</body>
</html>
