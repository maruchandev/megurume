<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Illuminate\Http\Request;
use App\Models\Genre;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

class RestaurantDetailController extends Controller
{
    public function show(Request $request, Restaurant $restaurant)
    {
        $user = $request->user();

        abort_unless(
            in_array($user->role, ['employee', 'admin'], true),
            403
        );

        if (
            $user->role === 'employee'
            && ! $user->is_initial_setup_completed
        ) {
            return redirect()->route('initial-setup');
        }

        $genreIds = [
            $restaurant->genre_id_1,
            $restaurant->genre_id_2,
            $restaurant->genre_id_3,
            $restaurant->genre_id_4,
            $restaurant->genre_id_5,
        ];

        $genres = Genre::whereIn('id', array_filter($genreIds))
            ->orderBy('display_order')
            ->pluck('name');

        $foodImages = array_filter([
            $restaurant->food_image_1,
            $restaurant->food_image_2,
            $restaurant->food_image_3,
            $restaurant->food_image_4,
            $restaurant->food_image_5,
        ]);

        // 対象店舗の平均評価を取得
        $averageRating = Review::where('restaurant_id', $restaurant->id)
            ->avg('rating');

        // 対象店舗の口コミを10件ずつ取得
        $reviews = Review::where('restaurant_id', $restaurant->id)
            ->orderBy('id')
            ->paginate(10);

        // お気に入り登録状態
        $isFavorite = DB::table('favorites')
            ->where('restaurant_id', $restaurant->id)
            ->where('user_id', $user->id)
            ->exists();

        // お気に入り登録人数
        $favoriteCount = DB::table('favorites')
            ->where('restaurant_id', $restaurant->id)
            ->count();

        return view('restaurants.show', [
            'restaurant' => $restaurant,
            'genres' => $genres,
            'foodImages' => $foodImages,
            'averageRating' => $averageRating,
            'reviews' => $reviews,
            'isFavorite' => $isFavorite,
            'favoriteCount' => $favoriteCount,
        ]);
    }
}
