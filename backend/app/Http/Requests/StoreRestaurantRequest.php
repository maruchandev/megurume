<?php

namespace App\Http\Requests;

use App\Models\Restaurant;
use App\Support\RestaurantPhotos;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $photo = ['nullable', 'file', 'mimes:'.RestaurantPhotos::MIMES, 'max:'.RestaurantPhotos::MAX_KILOBYTES];

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-() ]+$/'],
            'closed_days' => ['nullable', 'string', 'max:100'],
            'price_min' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            // 最低値が入力されているときだけ、最低値以上かを確認する
            'price_max' => ['nullable', 'integer', 'min:0', 'max:1000000', ...($this->filled('price_min') ? ['gte:price_min'] : [])],
            'genres' => ['required', 'array', 'min:1', 'max:'.Restaurant::MAX_GENRES],
            'genres.*' => ['integer', 'distinct', Rule::exists('genres', 'id')],
            'store_image' => $photo,
        ];

        foreach (range(1, Restaurant::MAX_FOOD_IMAGES) as $number) {
            $rules["food_image_{$number}"] = $photo;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'name' => '店舗名',
            'address' => '住所',
            'phone_number' => '電話番号',
            'closed_days' => '店休日',
            'price_min' => '価格帯の最低値',
            'price_max' => '価格帯の最大値',
            'genres' => 'ジャンル',
            'genres.*' => 'ジャンル',
            'store_image' => '店舗写真',
        ];

        foreach (range(1, Restaurant::MAX_FOOD_IMAGES) as $number) {
            $attributes["food_image_{$number}"] = "料理写真{$number}";
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'required' => ':attributeを入力してください。',
            'string' => ':attributeを正しく入力してください。',
            'array' => ':attributeの指定が正しくありません。',
            'boolean' => ':attributeの指定が正しくありません。',
            'integer' => ':attributeは整数で入力してください。',
            'min' => ':attributeは:min以上で入力してください。',
            'exists' => 'ジャンルの指定が正しくありません。',
            'distinct' => 'ジャンルが重複しています。',
            'gte' => '価格帯の最大値は最低値以上にしてください。',
            'file' => ':attributeはファイルを選択してください。',
            'mimes' => ':attributeはjpgまたはpngの画像を選択してください。',
            'genres.required' => 'ジャンルを選択してください。',
            'genres.min' => 'ジャンルを選択してください。',
            'genres.max' => 'ジャンルは'.Restaurant::MAX_GENRES.'つまで選択できます。',
            'phone_number.regex' => '電話番号は数字・ハイフン・括弧で入力してください。',
            'price_min.max' => ':attributeは:max以下で入力してください。',
            'price_max.max' => ':attributeは:max以下で入力してください。',
        ];

        // 文字数と写真のサイズは、同じmaxでも案内する内容が違うため項目ごとに指定する
        foreach (['name', 'address', 'phone_number', 'closed_days'] as $field) {
            $messages["{$field}.max"] = ':attributeは:max文字以内で入力してください。';
        }
        $photoFields = ['store_image', ...array_map(fn (int $number): string => "food_image_{$number}", range(1, Restaurant::MAX_FOOD_IMAGES))];
        foreach ($photoFields as $field) {
            $messages["{$field}.max"] = ':attributeは5MB以下の画像を選択してください。';
        }

        return $messages;
    }
}
