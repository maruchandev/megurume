<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function store(Request $request, Restaurant $restaurant): RedirectResponse
    {
        // 連続クリックや同時操作でも、(user_id, restaurant_id) の重複は一意制約で無視する
        Favorite::insertOrIgnore([
            'user_id' => $request->user()->id,
            'restaurant_id' => $restaurant->id,
            'created_at' => now(),
        ]);

        return redirect()->route('restaurants.show', $restaurant);
    }

    public function destroy(Request $request, Restaurant $restaurant): RedirectResponse
    {
        Favorite::where('user_id', $request->user()->id)
            ->where('restaurant_id', $restaurant->id)
            ->delete();

        return redirect()->route('restaurants.show', $restaurant);
    }
}
