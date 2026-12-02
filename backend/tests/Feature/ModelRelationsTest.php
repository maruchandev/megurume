<?php

namespace Tests\Feature;

use App\Models\DailyRecommendation;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Receipt;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_restaurant_returns_genres_in_slot_order_and_skips_empty_slots(): void
    {
        $meat = Genre::factory()->create(['name' => '肉料理']);
        $sushi = Genre::factory()->create(['name' => '寿司']);

        $restaurant = Restaurant::factory()->create([
            'genre_id_1' => $sushi->id,
            'genre_id_3' => $meat->id,
        ]);

        $this->assertSame(['寿司', '肉料理'], $restaurant->genres()->pluck('name')->all());
    }

    public function test_restaurant_returns_only_registered_food_images(): void
    {
        $restaurant = Restaurant::factory()->create([
            'food_image_1' => 'restaurants/a.jpg',
            'food_image_3' => 'restaurants/c.jpg',
        ]);

        $this->assertSame(['restaurants/a.jpg', 'restaurants/c.jpg'], $restaurant->foodImages()->all());
    }

    public function test_restaurant_casts_allowance_flag_to_boolean(): void
    {
        $restaurant = Restaurant::factory()->healthyLunch()->create()->fresh();

        $this->assertTrue($restaurant->is_healthy_lunch_eligible);
    }

    public function test_review_belongs_to_restaurant_and_user_and_keeps_deleted_author(): void
    {
        $review = Review::factory()->create(['rating' => 4, 'comment' => 'おいしい']);
        $review->user->delete();

        $review = $review->fresh();
        $this->assertSame(4, $review->rating);
        $this->assertNotNull($review->user);
        $this->assertTrue($review->user->trashed());
        $this->assertCount(1, $review->restaurant->reviews);
    }

    public function test_deleted_review_is_excluded_from_restaurant_reviews(): void
    {
        $review = Review::factory()->create();
        $review->delete();

        $this->assertCount(0, $review->restaurant->reviews);
    }

    public function test_favorite_uses_composite_key_without_updated_at(): void
    {
        $favorite = Favorite::factory()->create();

        $this->assertNotNull($favorite->created_at);
        $this->assertDatabaseHas('favorites', [
            'user_id' => $favorite->user_id,
            'restaurant_id' => $favorite->restaurant_id,
        ]);
        $this->assertCount(1, $favorite->user->favorites);
        $this->assertCount(1, $favorite->restaurant->favorites);
    }

    public function test_receipt_saves_without_created_at_and_updated_at(): void
    {
        $receipt = Receipt::factory()->create();
        $receipt->update(['amount' => 1200]);

        $receipt = $receipt->fresh();
        $this->assertSame(1200, $receipt->amount);
        $this->assertSame(Receipt::STATUS_PENDING, $receipt->status);
        $this->assertSame('receipts/sample.jpg', $receipt->image_key);
        $this->assertNull($receipt->reviewer);
    }

    public function test_rejected_receipt_keeps_comment_and_reviewer(): void
    {
        $receipt = Receipt::factory()->rejected('日付が読めません')->create()->fresh();

        $this->assertSame(Receipt::STATUS_REJECTED, $receipt->status);
        $this->assertSame('日付が読めません', $receipt->rejection_comment);
        $this->assertSame('admin', $receipt->reviewer->role);
        $this->assertNotNull($receipt->reviewed_at);
    }

    public function test_receipt_keeps_deleted_submitter_name(): void
    {
        $receipt = Receipt::factory()->create();
        $receipt->user->delete();

        $this->assertSame($receipt->user->full_name, $receipt->fresh()->user->full_name);
    }

    public function test_user_has_reviews_favorites_and_receipts(): void
    {
        $user = User::factory()->create();
        Review::factory()->for($user)->create();
        Favorite::factory()->for($user)->create();
        Receipt::factory()->for($user)->create();

        $this->assertCount(1, $user->reviews);
        $this->assertCount(1, $user->favorites);
        $this->assertCount(1, $user->receipts);
    }

    public function test_daily_recommendation_casts_date_and_has_no_updated_at(): void
    {
        $recommendation = DailyRecommendation::factory()->create([
            'recommendation_date' => '2026-12-03',
            'display_order' => 2,
        ])->fresh();

        $this->assertSame('2026-12-03', $recommendation->recommendation_date->toDateString());
        $this->assertSame(2, $recommendation->display_order);
        $this->assertNotNull($recommendation->restaurant);
    }
}
