<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRestaurantRequest;
use App\Models\Genre;
use App\Models\Restaurant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class RestaurantController extends Controller
{
    /**
     * 店舗登録画面を表示する
     */
    public function create(): View
    {
        $genres = Genre::orderBy('display_order')->get();

        return view('restaurants.create', compact('genres'));
    }

    /**
     * 店舗情報を登録する
     */
    public function store(StoreRestaurantRequest $request): RedirectResponse
    {
        // 入力内容を取得
        $data = $request->validated();

        // 店舗写真を保存
        if ($request->hasFile('store_image')) {
            $data['store_image'] = $request->file('store_image')
                ->store('restaurants', 'public');
        }

        // 料理写真を取得
        $foodImages = $request->file('food_images', []);

        // 料理写真の配列を登録データから除外
        unset($data['food_images']);

        // 料理写真を1枚ずつ保存
        foreach ($foodImages as $index => $image) {
            $column = 'food_image_' . ($index + 1);

            $data[$column] = $image->store(
                'restaurants',
                'public'
            );
        }

        // 店舗情報を登録
        $restaurant = new Restaurant($data);
        $restaurant->created_by = $request->user()->id;
        $restaurant->save();

        return redirect()
            ->route('home')
            ->with('success', '店舗情報を登録しました。');
    }
}
