<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestaurantIndexRequest;
use App\Models\DailyRecommendation;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Restaurant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class RestaurantController extends Controller
{
    public function index(RestaurantIndexRequest $request): View|RedirectResponse
    {
        $user = $request->user();

        // 社員のホーム画面。管理者と初回登録前の社員は、それぞれの画面へ案内する
        if ($user->role !== 'employee') {
            return redirect()->route('home');
        }
        if (! $user->is_initial_setup_completed) {
            return redirect()->route('initial-setup');
        }

        $filters = $request->validated();
        $genres = Genre::orderBy('display_order')->get();

        $restaurants = Restaurant::query()
            ->withAvg('reviews', 'rating')
            ->when($filters['keyword'] ?? null, function (Builder $query, string $keyword): void {
                // %と_は検索文字として扱い、ワイルドカードにしない
                $escaped = preg_replace('/[!%_]/', '!$0', $keyword);
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when($filters['genre'] ?? null, function (Builder $query, int|string $genreId): void {
                $query->where(function (Builder $query) use ($genreId): void {
                    foreach (range(1, Restaurant::MAX_GENRES) as $number) {
                        $query->orWhere("genre_id_{$number}", $genreId);
                    }
                });
            })
            // 指定した価格帯と、店舗の価格帯が重なる店舗を表示する。
            // 最低値だけの店舗は上限なし、最大値だけの店舗は下限なしとして扱い、どちらも未設定の店舗は含めない
            ->when($filters['price_from'] ?? null, fn (Builder $query, int|string $from) => $query->where(
                fn (Builder $query) => $query->where('price_max', '>=', $from)
                    ->orWhere(fn (Builder $query) => $query->whereNull('price_max')->whereNotNull('price_min')),
            ))
            ->when($filters['price_to'] ?? null, fn (Builder $query, int|string $to) => $query->where(
                fn (Builder $query) => $query->where('price_min', '<=', $to)
                    ->orWhere(fn (Builder $query) => $query->whereNull('price_min')->whereNotNull('price_max')),
            ))
            ->when($request->boolean('healthy_lunch'), fn (Builder $query) => $query->where('is_healthy_lunch_eligible', true))
            ->when($request->boolean('favorite'), fn (Builder $query) => $query->whereIn(
                'id',
                Favorite::where('user_id', $user->id)->select('restaurant_id'),
            ));

        // 並び替えは許可した選択肢だけを使い、評価・価格が未設定の店舗は最後に表示する
        match ($filters['sort'] ?? 'newest') {
            'rating_desc' => $restaurants->orderByRaw('reviews_avg_rating is null')->orderByDesc('reviews_avg_rating'),
            'rating_asc' => $restaurants->orderByRaw('reviews_avg_rating is null')->orderBy('reviews_avg_rating'),
            'price_asc' => $restaurants->orderByRaw('price_min is null')->orderBy('price_min'),
            'price_desc' => $restaurants->orderByRaw('price_min is null')->orderByDesc('price_min'),
            default => $restaurants->orderByDesc('created_at'),
        };
        $restaurants = $restaurants->orderByDesc('id')
            ->paginate(Restaurant::PER_PAGE)
            ->withQueryString();

        $recommendations = DailyRecommendation::todayFor($user);

        return view('restaurants.index', [
            'user' => $user,
            'restaurants' => $restaurants,
            'recommendations' => $recommendations,
            'genres' => $genres,
            'genreNames' => $genres->pluck('name', 'id'),
            // 一覧に出ている店舗と、今日のおすすめの店舗の両方で、お気に入りの星を表示する
            'favoriteIds' => Favorite::where('user_id', $user->id)
                ->whereIn('restaurant_id', $restaurants->pluck('id')->merge($recommendations->pluck('restaurant_id')))
                ->pluck('restaurant_id')
                ->all(),
            'filters' => $filters,
            'sorts' => RestaurantIndexRequest::SORTS,
            'priceOptions' => Restaurant::PRICE_OPTIONS,
        ]);
    }
}
