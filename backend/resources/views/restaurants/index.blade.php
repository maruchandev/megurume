<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ホーム | メグルメ</title>
</head>
<body>
    <x-header :user="$user" />

    <main>
        <x-status-message />

        <h1>店舗一覧</h1>
        <a href="{{ route('restaurants.create') }}">店舗登録</a>

        @if ($recommendations->isNotEmpty())
            <section>
                <h2>今日のおすすめ</h2>
                @foreach ($recommendations as $recommendation)
                    <x-restaurant-card
                        :restaurant="$recommendation->restaurant"
                        :genre-names="$genreNames"
                        :is-favorite="in_array($recommendation->restaurant_id, $favoriteIds, true)"
                    />
                @endforeach
            </section>
        @endif

        <form method="GET" action="{{ route('restaurants.index') }}">
            <label for="keyword">店舗名</label>
            <input type="search" id="keyword" name="keyword" value="{{ $filters['keyword'] ?? '' }}" maxlength="150">

            <details @open(collect($filters)->except(['keyword', 'sort'])->filter()->isNotEmpty())>
                <summary>絞り込み</summary>

                <label for="genre">ジャンル</label>
                <select id="genre" name="genre">
                    <option value="">指定なし</option>
                    @foreach ($genres as $genre)
                        <option value="{{ $genre->id }}" @selected((int) ($filters['genre'] ?? 0) === $genre->id)>{{ $genre->name }}</option>
                    @endforeach
                </select>

                <label for="price_from">価格帯（下限）</label>
                <select id="price_from" name="price_from">
                    <option value="">指定なし</option>
                    @foreach ($priceOptions as $price)
                        <option value="{{ $price }}" @selected((int) ($filters['price_from'] ?? 0) === $price)>{{ number_format($price) }}円</option>
                    @endforeach
                </select>

                <label for="price_to">価格帯（上限）</label>
                <select id="price_to" name="price_to">
                    <option value="">指定なし</option>
                    @foreach ($priceOptions as $price)
                        <option value="{{ $price }}" @selected((int) ($filters['price_to'] ?? 0) === $price)>{{ number_format($price) }}円</option>
                    @endforeach
                </select>

                <label>
                    <input type="checkbox" name="healthy_lunch" value="1" @checked(! empty($filters['healthy_lunch']))>
                    健康ランチ手当対象のみ
                </label>

                <label>
                    <input type="checkbox" name="favorite" value="1" @checked(! empty($filters['favorite']))>
                    お気に入りのみ
                </label>
            </details>

            <label for="sort">並び替え</label>
            <select id="sort" name="sort">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit">検索</button>
            <a href="{{ route('restaurants.index') }}">検索・絞り込み解除</a>

            @if ($errors->any())
                <ul role="alert">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </form>

        @forelse ($restaurants as $restaurant)
            <x-restaurant-card
                :restaurant="$restaurant"
                :genre-names="$genreNames"
                :is-favorite="in_array($restaurant->id, $favoriteIds, true)"
            />
        @empty
            <p>条件に合う店舗がありません。</p>
        @endforelse

        {{ $restaurants->links() }}
    </main>
</body>
</html>
