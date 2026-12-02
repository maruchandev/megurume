<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $restaurant->name }} | メグルメ</title>
</head>
<body>
    <x-header :user="$user" />

    <main>
        <a href="{{ route('restaurants.index') }}">戻る</a>
        <x-status-message />

        <h1>{{ $restaurant->name }}</h1>

        @if ($restaurant->is_healthy_lunch_eligible)
            <p style="color: #c00">健康ランチ手当あり</p>
        @endif

        @if ($canEdit)
            <a href="{{ route('restaurants.edit', $restaurant) }}">店舗編集</a>
        @endif

        <dl>
            <dt>住所</dt>
            <dd>{{ $restaurant->address }}</dd>
            <dt>電話番号</dt>
            <dd>{{ $restaurant->phone_number ?? '未登録' }}</dd>
            <dt>店休日</dt>
            <dd>{{ $restaurant->closed_days ?? '未登録' }}</dd>
            <dt>価格帯</dt>
            <dd>
                @if ($restaurant->price_min !== null && $restaurant->price_max !== null)
                    ¥{{ number_format($restaurant->price_min) }}〜¥{{ number_format($restaurant->price_max) }}
                @elseif ($restaurant->price_min !== null)
                    ¥{{ number_format($restaurant->price_min) }}〜
                @elseif ($restaurant->price_max !== null)
                    〜¥{{ number_format($restaurant->price_max) }}
                @else
                    価格未設定
                @endif
            </dd>
            <dt>ジャンル</dt>
            <dd>{{ $genres->pluck('name')->implode('・') }}</dd>
            <dt>評価</dt>
            <dd>
                @if ($averageRating !== null)
                    {{ str_repeat('★', (int) round($averageRating)) }}{{ str_repeat('☆', 5 - (int) round($averageRating)) }}
                    {{ number_format($averageRating, 1) }}
                @else
                    評価なし
                @endif
            </dd>
        </dl>

        <section>
            <h2>写真</h2>
            @if ($restaurant->store_image)
                <img src="{{ Storage::disk('public')->url($restaurant->store_image) }}" alt="{{ $restaurant->name }}の店舗写真" width="240">
            @else
                <p>📷 店舗写真なし</p>
            @endif

            @forelse ($foodImages as $image)
                <img src="{{ Storage::disk('public')->url($image) }}" alt="{{ $restaurant->name }}の料理写真" width="160">
            @empty
                <p>📷 料理写真なし</p>
            @endforelse
        </section>

        <section>
            <h2>お気に入り</h2>
            <p>登録人数：{{ $favoriteCount }}人</p>
            @if ($isFavorite)
                <form method="POST" action="{{ route('restaurants.favorite.destroy', $restaurant) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit">お気に入り解除</button>
                </form>
            @else
                <form method="POST" action="{{ route('restaurants.favorite.store', $restaurant) }}">
                    @csrf
                    <button type="submit">お気に入り登録</button>
                </form>
            @endif
        </section>

        {{-- 口コミの登録・編集・削除、領収書提出は、それぞれの画面のPRで追加する --}}
        <section>
            <h2>口コミ</h2>
            @forelse ($reviews as $review)
                <article>
                    <p>
                        {{ $review->user->username ?: $review->user->full_name }}
                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                        <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('Y/m/d') }}</time>
                    </p>
                    @if ($review->comment !== null && $review->comment !== '')
                        <p>{{ $review->comment }}</p>
                    @endif
                </article>
            @empty
                <p>口コミはまだありません。</p>
            @endforelse

            {{ $reviews->links() }}
        </section>
    </main>
</body>
</html>
