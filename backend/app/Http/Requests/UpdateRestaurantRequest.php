<?php

namespace App\Http\Requests;

use App\Models\Restaurant;

class UpdateRestaurantRequest extends StoreRestaurantRequest
{
    /**
     * 入力チェックの前に、登録した社員本人かを確認する。
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('restaurant'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        // 登録済みの写真を削除するかどうか
        $rules['remove_store_image'] = ['nullable', 'boolean'];
        foreach (range(1, Restaurant::MAX_FOOD_IMAGES) as $number) {
            $rules["remove_food_image_{$number}"] = ['nullable', 'boolean'];
        }

        return $rules;
    }
}
