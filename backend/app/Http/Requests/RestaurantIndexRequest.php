<?php

namespace App\Http\Requests;

use App\Models\Restaurant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RestaurantIndexRequest extends FormRequest
{
    public const SORTS = [
        'newest' => '新着順',
        'rating_desc' => '評価が高い順',
        'rating_asc' => '評価が低い順',
        'price_asc' => '価格が安い順',
        'price_desc' => '価格が高い順',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:150'],
            'genre' => ['nullable', 'integer', Rule::exists('genres', 'id')],
            'price_from' => ['nullable', 'integer', Rule::in(Restaurant::PRICE_OPTIONS)],
            // 下限が指定されているときだけ、下限以上かを確認する
            'price_to' => ['nullable', 'integer', Rule::in(Restaurant::PRICE_OPTIONS), ...($this->filled('price_from') ? ['gte:price_from'] : [])],
            'healthy_lunch' => ['nullable', 'boolean'],
            'favorite' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'keyword' => '店舗名',
            'genre' => 'ジャンル',
            'price_from' => '価格帯の下限',
            'price_to' => '価格帯の上限',
            'sort' => '並び替え',
        ];
    }
}
