<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class FavoriteController extends Controller
{
    // お気に入り登録
    public function store(
        Request $request,
        Restaurant $restaurant
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user->role === 'employee', 403);

        if (! $user->is_initial_setup_completed) {
            return redirect()->route('initial-setup');
        }

        DB::table('favorites')->upsert([
            [
                'user_id' => $user->id,
                'restaurant_id' => $restaurant->id,
                'created_at' => now(),
            ],
        ], ['user_id', 'restaurant_id'], ['user_id']);

        return redirect()->route('restaurants.show', $restaurant);
    }

    // お気に入り解除
    public function destroy(
        Request $request,
        Restaurant $restaurant
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user->role === 'employee', 403);

        if (! $user->is_initial_setup_completed) {
            return redirect()->route('initial-setup');
        }

        DB::table('favorites')
            ->where('user_id', $user->id)
            ->where('restaurant_id', $restaurant->id)
            ->delete();

        return redirect()->route('restaurants.show', $restaurant);
    }
}