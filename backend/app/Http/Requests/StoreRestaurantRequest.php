<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRestaurantRequest extends FormRequest
{
    /**
     * このリクエストを実行する権限があるか判定する
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 店舗名
            'name' => ['required', 'string', 'max:150'],

            // 住所
            'address' => ['required', 'string', 'max:255'],

            // 電話番号
            'phone_number' => ['nullable', 'string', 'max:20'],

            // 店休日
            'closed_days' => ['nullable', 'string', 'max:100'],

            // 価格帯
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0', 'gte:price_min'],

            // ジャンル（最低1つは必須）
            'genre_id_1' => ['required', 'integer', 'exists:genres,id'],
            'genre_id_2' => ['nullable', 'integer', 'exists:genres,id'],
            'genre_id_3' => ['nullable', 'integer', 'exists:genres,id'],
            'genre_id_4' => ['nullable', 'integer', 'exists:genres,id'],
            'genre_id_5' => ['nullable', 'integer', 'exists:genres,id'],

            // 店舗写真（任意・1枚）
            'store_image' => ['nullable', 'image'],

            // 料理写真（任意・最大5枚）
            'food_images' => ['nullable', 'array', 'max:5'],
            'food_images.*' => ['image'],
        ];
    }
}
