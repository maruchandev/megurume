<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DesignDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_password_and_name_survive_soft_deletion(): void
    {
        $user = User::factory()->create(['full_name' => '開発社員']);

        $this->assertTrue(Hash::check('password', $user->getAuthPassword()));
        $this->assertFalse($user->is_initial_setup_completed);
        $user->delete();

        $this->assertNull(User::find($user->id));
        $this->assertSame('開発社員', User::withTrashed()->findOrFail($user->id)->full_name);
    }

    public function test_restaurant_stores_photo_paths_and_defaults_to_no_allowance(): void
    {
        $restaurantId = $this->createRestaurant();
        $restaurant = DB::table('restaurants')->find($restaurantId);

        $this->assertSame('restaurants/store.jpg', $restaurant->store_image);
        $this->assertSame('restaurants/food.jpg', $restaurant->food_image_1);
        $this->assertFalse((bool) $restaurant->is_healthy_lunch_eligible);
        $this->assertNull($restaurant->phone_number);
    }

    public function test_same_restaurant_cannot_be_recommended_twice_to_one_user_on_one_day(): void
    {
        $restaurantId = $this->createRestaurant();
        $userId = DB::table('restaurants')->where('id', $restaurantId)->value('created_by');
        $recommendation = [
            'user_id' => $userId,
            'restaurant_id' => $restaurantId,
            'recommendation_date' => '2026-11-30',
            'display_order' => 1,
            'created_at' => now(),
        ];
        DB::table('daily_recommendations')->insert($recommendation);

        $this->expectException(QueryException::class);
        DB::table('daily_recommendations')->insert([...$recommendation, 'display_order' => 2]);
    }

    public function test_receipt_can_store_image_path_and_rejection_reason(): void
    {
        $restaurantId = $this->createRestaurant();
        $userId = DB::table('restaurants')->where('id', $restaurantId)->value('created_by');
        $receiptId = DB::table('receipts')->insertGetId([
            'user_id' => $userId,
            'restaurant_id' => $restaurantId,
            'amount' => 1000,
            'receipt_date' => '2026-11-30',
            'image_key' => 'receipts/sample.jpg',
            'rejection_comment' => '金額を確認してください',
            'status' => 'rejected',
            'submitted_at' => now(),
            'reviewed_by' => $userId,
            'reviewed_at' => now(),
        ]);

        $receipt = DB::table('receipts')->find($receiptId);
        $this->assertSame('receipts/sample.jpg', $receipt->image_key);
        $this->assertSame('金額を確認してください', $receipt->rejection_comment);
    }

    private function createRestaurant(): int
    {
        $user = User::factory()->create();
        $genreId = DB::table('genres')->insertGetId(['name' => '和食', 'display_order' => 1]);

        return DB::table('restaurants')->insertGetId([
            'name' => '開発用店舗',
            'address' => 'テスト住所',
            'created_by' => $user->id,
            'genre_id_1' => $genreId,
            'store_image' => 'restaurants/store.jpg',
            'food_image_1' => 'restaurants/food.jpg',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
