@props(['restaurant', 'genreNames', 'isFavorite' => false])

@php
    $min = $restaurant->price_min;
    $max = $restaurant->price_max;
    $price = match (true) {
        $min !== null && $max !== null => '¥'.number_format($min).'〜¥'.number_format($max),
        $min !== null => '¥'.number_format($min).'〜',
        $max !== null => '〜¥'.number_format($max),
        default => '価格未設定',
    };
    $names = collect($restaurant->genreIds())->map(fn (int $id): ?string => $genreNames[$id] ?? null)->filter();
@endphp

<article>
    @if ($restaurant->food_image_1)
        <img src="{{ Storage::disk('public')->url($restaurant->food_image_1) }}" alt="{{ $restaurant->name }}の料理写真" width="160">
    @else
        <p>写真なし</p>
    @endif

    <h3>
        <a href="{{ route('restaurants.show', $restaurant) }}">{{ $restaurant->name }}</a>
        @if ($isFavorite)
            <span style="color: #e6b800" aria-label="お気に入り">★</span>
        @endif
    </h3>

    <p>{{ $price }}</p>
    <p>{{ $names->implode('・') }}</p>
    <p>
        @if ($restaurant->reviews_avg_rating !== null)
            評価 {{ number_format($restaurant->reviews_avg_rating, 1) }}
        @else
            評価なし
        @endif
    </p>

    @if ($restaurant->is_healthy_lunch_eligible)
        <p style="color: #c00">健康ランチ手当あり</p>
    @endif
</article>
