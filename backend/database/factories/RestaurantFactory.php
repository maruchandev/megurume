<?php

namespace Database\Factories;

use App\Models\Genre;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $priceMin = fake()->numberBetween(5, 12) * 100;

        return [
            'name' => fake()->unique()->bothify('開発用店舗######'),
            'address' => '東京都千代田区テスト1-1-1',
            'closed_days' => null,
            'price_min' => $priceMin,
            'price_max' => $priceMin + 500,
            'is_healthy_lunch_eligible' => false,
            'phone_number' => null,
            'created_by' => User::factory(),
            'genre_id_1' => Genre::factory(),
            'genre_id_2' => null,
            'genre_id_3' => null,
            'genre_id_4' => null,
            'genre_id_5' => null,
            'store_image' => null,
            'food_image_1' => null,
            'food_image_2' => null,
            'food_image_3' => null,
            'food_image_4' => null,
            'food_image_5' => null,
        ];
    }

    public function healthyLunch(): static
    {
        return $this->state(['is_healthy_lunch_eligible' => true]);
    }
}
