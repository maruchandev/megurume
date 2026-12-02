<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantShowTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employee = User::factory()->create(['is_initial_setup_completed' => true]);
    }

    public function test_guest_admin_and_unregistered_employee_cannot_open_the_detail(): void
    {
        $restaurant = Restaurant::factory()->create();
        $admin = User::factory()->create(['role' => 'admin', 'is_initial_setup_completed' => true]);
        $newcomer = User::factory()->create(['is_initial_setup_completed' => false]);

        $this->get(route('restaurants.show', $restaurant))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('restaurants.show', $restaurant))->assertRedirect(route('home'));
        $this->actingAs($newcomer)->get(route('restaurants.show', $restaurant))->assertRedirect(route('initial-setup'));
    }

    public function test_detail_shows_the_registered_information(): void
    {
        $sushi = Genre::factory()->create(['name' => '寿司']);
        $seafood = Genre::factory()->create(['name' => '海鮮']);
        $restaurant = Restaurant::factory()->healthyLunch()->create([
            'name' => '寿司よし',
            'address' => '東京都千代田区1-1',
            'phone_number' => '03-1234-5678',
            'closed_days' => '日曜',
            'price_min' => 1000,
            'price_max' => 2000,
            'genre_id_1' => $sushi->id,
            'genre_id_2' => $seafood->id,
            'store_image' => 'restaurants/store.jpg',
            'food_image_1' => 'restaurants/food1.jpg',
            'food_image_3' => 'restaurants/food3.jpg',
        ]);

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('寿司よし')
            ->assertSee('東京都千代田区1-1')
            ->assertSee('03-1234-5678')
            ->assertSee('日曜')
            ->assertSee('¥1,000〜¥2,000')
            ->assertSee('寿司・海鮮')
            ->assertSee('健康ランチ手当あり')
            ->assertSee('storage/restaurants/store.jpg', false)
            ->assertSee('storage/restaurants/food1.jpg', false)
            ->assertSee('storage/restaurants/food3.jpg', false)
            ->assertSee('評価なし')
            ->assertSee('口コミはまだありません。');
    }

    public function test_detail_shows_photo_marks_and_placeholders_when_nothing_is_registered(): void
    {
        $restaurant = Restaurant::factory()->create([
            'phone_number' => null,
            'closed_days' => null,
            'price_min' => null,
            'price_max' => null,
        ]);

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('店舗写真なし')
            ->assertSee('料理写真なし')
            ->assertSee('価格未設定')
            ->assertSee('未登録')
            ->assertDontSee('健康ランチ手当あり');
    }

    public function test_average_rating_is_shown_as_five_step_stars(): void
    {
        $restaurant = Restaurant::factory()->create();
        Review::factory()->for($restaurant)->create(['rating' => 5]);
        Review::factory()->for($restaurant)->create(['rating' => 4]);
        Review::factory()->for($restaurant)->create(['rating' => 1])->delete();

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertSee('★★★★★')
            ->assertSee('4.5');
    }

    public function test_reviews_are_listed_ten_at_a_time_newest_first(): void
    {
        $restaurant = Restaurant::factory()->create();
        foreach (range(1, 11) as $number) {
            Review::factory()->for($restaurant)->create([
                'comment' => sprintf('コメント%02d', $number),
                'created_at' => now()->subDays(12 - $number),
            ]);
        }

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertViewHas('reviews', fn ($page) => $page->count() === 10 && $page->total() === 11)
            ->assertSeeInOrder(['コメント11', 'コメント10'])
            ->assertDontSee('コメント01');

        $this->get(route('restaurants.show', [$restaurant, 'reviews_page' => 2]))
            ->assertSee('コメント01')
            ->assertDontSee('コメント11');
    }

    public function test_review_of_a_deleted_user_is_still_shown_and_deleted_review_is_not(): void
    {
        $restaurant = Restaurant::factory()->create();
        $author = User::factory()->create(['username' => '退職した人']);
        Review::factory()->for($restaurant)->for($author)->create(['comment' => '残る口コミ']);
        Review::factory()->for($restaurant)->create(['comment' => '消した口コミ'])->delete();
        $author->delete();

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertSee('退職した人')
            ->assertSee('残る口コミ')
            ->assertDontSee('消した口コミ');
    }

    public function test_review_text_is_escaped(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => '<b>店</b>']);
        Review::factory()->for($restaurant)->create(['comment' => '<script>alert(1)</script>']);

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<b>店</b>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_edit_link_is_shown_only_to_the_employee_who_registered_the_restaurant(): void
    {
        $restaurant = Restaurant::factory()->create(['created_by' => $this->employee->id]);
        $other = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertSee(route('restaurants.edit', $restaurant), false);
        $this->actingAs($other)->get(route('restaurants.show', $restaurant))
            ->assertDontSee(route('restaurants.edit', $restaurant), false);
    }

    public function test_favorite_button_and_count_follow_the_current_user(): void
    {
        $restaurant = Restaurant::factory()->create();
        Favorite::factory()->create(['restaurant_id' => $restaurant->id]);

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant))
            ->assertSee('登録人数：1人')
            ->assertSee('お気に入り登録')
            ->assertDontSee('お気に入り解除');

        Favorite::factory()->create(['user_id' => $this->employee->id, 'restaurant_id' => $restaurant->id]);

        $this->get(route('restaurants.show', $restaurant))
            ->assertSee('登録人数：2人')
            ->assertSee('お気に入り解除');
    }

    public function test_deleted_restaurant_returns_not_found(): void
    {
        $restaurant = Restaurant::factory()->create();
        $restaurant->delete();

        $this->actingAs($this->employee)->get(route('restaurants.show', $restaurant->id))->assertNotFound();
    }

    public function test_list_cards_link_to_the_detail_and_to_registration(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->actingAs($this->employee)->get(route('restaurants.index'))
            ->assertSee(route('restaurants.show', $restaurant), false)
            ->assertSee(route('restaurants.create'), false);
    }
}
