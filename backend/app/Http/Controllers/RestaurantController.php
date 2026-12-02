<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestaurantIndexRequest;
use App\Http\Requests\StoreRestaurantRequest;
use App\Http\Requests\UpdateRestaurantRequest;
use App\Models\DailyRecommendation;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Restaurant;
use App\Support\RestaurantPhotos;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class RestaurantController extends Controller
{
    public function index(RestaurantIndexRequest $request): View
    {
        $user = $request->user();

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

    public function show(Request $request, Restaurant $restaurant): View
    {
        $user = $request->user();

        return view('restaurants.show', [
            'user' => $user,
            'restaurant' => $restaurant,
            'genres' => $restaurant->genres(),
            'foodImages' => $restaurant->foodImages(),
            'averageRating' => $restaurant->reviews()->avg('rating'),
            // 口コミは10件ずつ表示する。投稿者が削除済みでも表示する
            'reviews' => $restaurant->reviews()
                ->with('user')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(10, pageName: 'reviews_page'),
            'favoriteCount' => $restaurant->favorites()->count(),
            'isFavorite' => $restaurant->favorites()->where('user_id', $user->id)->exists(),
            'canEdit' => $user->can('update', $restaurant),
        ]);
    }

    public function create(Request $request): View
    {
        return view('restaurants.create', [
            'user' => $request->user(),
            'genres' => Genre::orderBy('display_order')->get(),
        ]);
    }

    public function store(StoreRestaurantRequest $request, RestaurantPhotos $photos): RedirectResponse
    {
        $uploaded = [];

        try {
            DB::transaction(function () use ($request, $photos, &$uploaded): void {
                $attributes = $this->attributes($request);

                foreach (Restaurant::photoColumns() as $column) {
                    if ($file = $request->file($column)) {
                        $attributes[$column] = $uploaded[] = $photos->store($file);
                    }
                }

                $restaurant = new Restaurant($attributes);
                // 登録者は、ログイン中の社員からサーバー側で設定する
                $restaurant->created_by = $request->user()->id;
                $restaurant->save();
            });
        } catch (Throwable $exception) {
            // DBへの保存に失敗した場合は、保存済みの新しい写真を片付ける
            $photos->delete($uploaded);

            throw $exception;
        }

        return redirect()->route('restaurants.index')->with('status', '店舗情報を登録しました。');
    }

    public function edit(Request $request, Restaurant $restaurant): View
    {
        Gate::authorize('update', $restaurant);

        return view('restaurants.edit', [
            'user' => $request->user(),
            'restaurant' => $restaurant,
            'genres' => Genre::orderBy('display_order')->get(),
            'selectedGenreIds' => $restaurant->genreIds(),
        ]);
    }

    public function update(UpdateRestaurantRequest $request, Restaurant $restaurant, RestaurantPhotos $photos): RedirectResponse
    {
        $attributes = $this->attributes($request);
        $uploaded = [];
        $replaced = [];

        foreach (Restaurant::photoColumns() as $column) {
            if ($file = $request->file($column)) {
                $attributes[$column] = $uploaded[] = $photos->store($file);
                $replaced[] = $restaurant->{$column};
            } elseif ($request->boolean("remove_{$column}")) {
                $attributes[$column] = null;
                $replaced[] = $restaurant->{$column};
            }
        }

        try {
            $restaurant->update($attributes);
        } catch (Throwable $exception) {
            $photos->delete($uploaded);

            throw $exception;
        }

        // 古い写真は、DBの更新が成功してから削除する
        $photos->delete($replaced);

        return redirect()->route('restaurants.index')->with('status', '店舗情報を更新しました。');
    }

    public function destroy(Restaurant $restaurant): RedirectResponse
    {
        Gate::authorize('delete', $restaurant);

        // 論理削除する。口コミ・領収書・写真は履歴として残す
        $restaurant->delete();

        return redirect()->route('restaurants.index')->with('status', '店舗情報を削除しました。');
    }

    /**
     * 入力された項目から、店舗の保存内容を作る。写真と登録者は含めない。
     *
     * @return array<string, mixed>
     */
    private function attributes(StoreRestaurantRequest $request): array
    {
        $validated = $request->validated();

        $attributes = [
            'name' => $validated['name'],
            'address' => $validated['address'],
            'phone_number' => $validated['phone_number'] ?? null,
            'closed_days' => $validated['closed_days'] ?? null,
            'price_min' => $validated['price_min'] ?? null,
            'price_max' => $validated['price_max'] ?? null,
        ];

        // ジャンルは、ジャンルマスタの表示順に並べてジャンル1〜5へ保存する
        $genreIds = Genre::whereIn('id', $validated['genres'])->orderBy('display_order')->orderBy('id')->pluck('id')->values();
        foreach (range(1, Restaurant::MAX_GENRES) as $number) {
            $attributes["genre_id_{$number}"] = $genreIds[$number - 1] ?? null;
        }

        return $attributes;
    }
}
