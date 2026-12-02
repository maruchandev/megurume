<?php

namespace Database\Factories;

use App\Models\Receipt;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'restaurant_id' => Restaurant::factory(),
            'amount' => fake()->numberBetween(5, 15) * 100,
            'receipt_date' => now()->toDateString(),
            'image_key' => 'receipts/sample.jpg',
            'rejection_comment' => null,
            'status' => Receipt::STATUS_PENDING,
            'submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => Receipt::STATUS_APPROVED,
            'reviewed_by' => User::factory()->state(['role' => 'admin']),
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(string $comment = '金額を確認してください'): static
    {
        return $this->state(fn () => [
            'status' => Receipt::STATUS_REJECTED,
            'rejection_comment' => $comment,
            'reviewed_by' => User::factory()->state(['role' => 'admin']),
            'reviewed_at' => now(),
        ]);
    }
}
