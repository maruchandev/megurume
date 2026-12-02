<?php

namespace Database\Factories;

use App\Models\DailyRecommendation;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyRecommendation>
 */
class DailyRecommendationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'restaurant_id' => Restaurant::factory(),
            'recommendation_date' => now()->toDateString(),
            'display_order' => 1,
        ];
    }
}
