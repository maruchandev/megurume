<?php

namespace Tests\Feature;

use App\Models\DailyRecommendation;
use App\Models\Favorite;
use App\Models\Genre;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employee = User::factory()->create(['is_initial_setup_completed' => true]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('restaurants.index'))->assertRedirect(route('login'));
    }

    public function test_admin_is_redirected_to_home(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_initial_setup_completed' => true]);

        $this->actingAs($admin)->get(route('restaurants.index'))->assertRedirect(route('home'));
    }

    public function test_employee_before_initial_setup_is_redirected_to_setup(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);

        $this->actingAs($user)->get(route('restaurants.index'))->assertRedirect(route('initial-setup'));
    }

    public function test_empty_list_shows_message(): void
    {
        $this->actingAs($this->employee)->get(route('restaurants.index'))
            ->assertOk()
            ->assertSee('条件に合う店舗がありません。')
            ->assertDontSee('今日のおすすめ');
    }

    public function test_card_shows_photo_name_price_genres_rating_and_allowance_mark(): void
    {
        $genre = Genre::factory()->create(['name' => '寿司']);
        $restaurant = Restaurant::factory()->healthyLunch()->create([
            'name' => '寿司よし',
            'price_min' => 1000,
            'price_max' => 2000,
            'genre_id_1' => $genre->id,
            'food_image_1' => 'restaurants/sushi.jpg',
        ]);
        Review::factory()->for($restaurant)->create(['rating' => 5]);
        Review::factory()->for($restaurant)->create(['rating' => 4]);

        $this->actingAs($this->employee)->get(route('restaurants.index'))
            ->assertOk()
            ->assertSee('寿司よし')
            ->assertSee('¥1,000〜¥2,000')
            ->assertSee('寿司')
            ->assertSee('評価 4.5')
            ->assertSee('健康ランチ手当あり')
            ->assertSee('storage/restaurants/sushi.jpg', false);
    }

    public function test_restaurant_without_reviews_price_or_photo_is_still_listed(): void
    {
        Restaurant::factory()->create(['name' => '新店', 'price_min' => null, 'price_max' => null]);

        $this->actingAs($this->employee)->get(route('restaurants.index'))
            ->assertSee('新店')
            ->assertSee('評価なし')
            ->assertSee('価格未設定')
            ->assertSee('写真なし');
    }

    public function test_deleted_restaurant_and_deleted_review_are_excluded(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => '閉店した店']);
        $restaurant->delete();
        $visible = Restaurant::factory()->create(['name' => '営業中の店']);
        Review::factory()->for($visible)->create(['rating' => 1])->delete();

        $this->actingAs($this->employee)->get(route('restaurants.index'))
            ->assertDontSee('閉店した店')
            ->assertSee('営業中の店')
            ->assertSee('評価なし');
    }

    public function test_name_search_matches_partially_and_treats_wildcards_literally(): void
    {
        Restaurant::factory()->create(['name' => '街の食堂']);
        Restaurant::factory()->create(['name' => '100%果汁店']);
        Restaurant::factory()->create(['name' => 'ラーメン屋']);

        $this->actingAs($this->employee)->get(route('restaurants.index', ['keyword' => '食堂']))
            ->assertSee('街の食堂')->assertDontSee('ラーメン屋');

        $this->get(route('restaurants.index', ['keyword' => '%']))
            ->assertSee('100%果汁店')->assertDontSee('街の食堂');

        $this->get(route('restaurants.index', ['keyword' => '_']))
            ->assertSee('条件に合う店舗がありません。');
    }

    public function test_genre_filter_matches_any_of_the_five_genre_slots(): void
    {
        $curry = Genre::factory()->create(['name' => 'カレー']);
        $other = Genre::factory()->create(['name' => 'その他']);
        Restaurant::factory()->create(['name' => 'ジャンル3にカレー', 'genre_id_1' => $other->id, 'genre_id_3' => $curry->id]);
        Restaurant::factory()->create(['name' => 'カレー無し', 'genre_id_1' => $other->id]);

        $this->actingAs($this->employee)->get(route('restaurants.index', ['genre' => $curry->id]))
            ->assertSee('ジャンル3にカレー')
            ->assertDontSee('カレー無し');
    }

    public function test_price_range_keeps_restaurants_whose_range_overlaps(): void
    {
        Restaurant::factory()->create(['name' => '安い店', 'price_min' => 500, 'price_max' => 800]);
        Restaurant::factory()->create(['name' => '中間の店', 'price_min' => 800, 'price_max' => 1500]);
        Restaurant::factory()->create(['name' => '高い店', 'price_min' => 3000, 'price_max' => 4000]);
        Restaurant::factory()->create(['name' => '価格なしの店', 'price_min' => null, 'price_max' => null]);

        $this->actingAs($this->employee)
            ->get(route('restaurants.index', ['price_from' => 1000, 'price_to' => 2000]))
            ->assertSee('中間の店')
            ->assertDontSee('安い店')
            ->assertDontSee('高い店')
            ->assertDontSee('価格なしの店');
    }

    public function test_price_upper_bound_below_lower_bound_is_rejected(): void
    {
        $this->actingAs($this->employee)
            ->from(route('restaurants.index'))
            ->get(route('restaurants.index', ['price_from' => 2000, 'price_to' => 1000]))
            ->assertRedirect(route('restaurants.index'))
            ->assertSessionHasErrors('price_to');
    }

    public function test_price_range_may_have_only_one_side(): void
    {
        Restaurant::factory()->create(['name' => '安い店', 'price_min' => 500, 'price_max' => 800]);
        Restaurant::factory()->create(['name' => '高い店', 'price_min' => 3000, 'price_max' => 4000]);

        $this->actingAs($this->employee)->get(route('restaurants.index', ['price_to' => 1000]))
            ->assertSessionHasNoErrors()
            ->assertSee('安い店')
            ->assertDontSee('高い店');

        $this->get(route('restaurants.index', ['price_from' => 2000]))
            ->assertSessionHasNoErrors()
            ->assertSee('高い店')
            ->assertDontSee('安い店');
    }

    public function test_restaurant_with_only_one_price_bound_is_treated_as_open_ended(): void
    {
        Restaurant::factory()->create(['name' => '最低値だけの店', 'price_min' => 800, 'price_max' => null]);
        Restaurant::factory()->create(['name' => '最大値だけの店', 'price_min' => null, 'price_max' => 1000]);

        $this->actingAs($this->employee);

        // 「¥800〜」は上限なし、「〜¥1,000」は下限なしとして、指定した範囲と重なるかを見る
        $this->get(route('restaurants.index', ['price_from' => 3000]))
            ->assertSee('最低値だけの店')->assertDontSee('最大値だけの店');
        $this->get(route('restaurants.index', ['price_to' => 500]))
            ->assertSee('最大値だけの店')->assertDontSee('最低値だけの店');
        $this->get(route('restaurants.index', ['price_from' => 500, 'price_to' => 1000]))
            ->assertSee('最低値だけの店')->assertSee('最大値だけの店');
        $this->get(route('restaurants.index', ['price_from' => 2000, 'price_to' => 3000]))
            ->assertSee('最低値だけの店')->assertDontSee('最大値だけの店');
    }

    public function test_price_outside_the_offered_options_is_rejected(): void
    {
        $this->actingAs($this->employee)
            ->get(route('restaurants.index', ['price_from' => 700]))
            ->assertSessionHasErrors('price_from');
    }

    public function test_healthy_lunch_filter(): void
    {
        Restaurant::factory()->healthyLunch()->create(['name' => '手当あり店']);
        Restaurant::factory()->create(['name' => '手当なし店']);

        $this->actingAs($this->employee)->get(route('restaurants.index', ['healthy_lunch' => 1]))
            ->assertSee('手当あり店')->assertDontSee('手当なし店');
    }

    public function test_favorite_filter_and_star_use_only_own_favorites(): void
    {
        $mine = Restaurant::factory()->create(['name' => '私のお気に入り']);
        $others = Restaurant::factory()->create(['name' => '他人のお気に入り']);
        $none = Restaurant::factory()->create(['name' => '未登録の店']);
        Favorite::factory()->create(['user_id' => $this->employee->id, 'restaurant_id' => $mine->id]);
        Favorite::factory()->create(['restaurant_id' => $others->id]);

        $this->actingAs($this->employee)->get(route('restaurants.index', ['favorite' => 1]))
            ->assertSee('私のお気に入り')
            ->assertDontSee('他人のお気に入り')
            ->assertDontSee('未登録の店');

        $this->get(route('restaurants.index'))->assertSee('aria-label="お気に入り"', false);
    }

    public function test_sort_by_rating_puts_unrated_restaurants_last(): void
    {
        $low = Restaurant::factory()->create(['name' => '低評価店']);
        $high = Restaurant::factory()->create(['name' => '高評価店']);
        Restaurant::factory()->create(['name' => '評価なし店']);
        Review::factory()->for($low)->create(['rating' => 2]);
        Review::factory()->for($high)->create(['rating' => 5]);

        $this->actingAs($this->employee)->get(route('restaurants.index', ['sort' => 'rating_desc']))
            ->assertSeeInOrder(['高評価店', '低評価店', '評価なし店']);
        $this->get(route('restaurants.index', ['sort' => 'rating_asc']))
            ->assertSeeInOrder(['低評価店', '高評価店', '評価なし店']);
    }

    public function test_sort_by_price_puts_unpriced_restaurants_last(): void
    {
        Restaurant::factory()->create(['name' => '高額店', 'price_min' => 3000, 'price_max' => 4000]);
        Restaurant::factory()->create(['name' => '格安店', 'price_min' => 500, 'price_max' => 800]);
        Restaurant::factory()->create(['name' => '価格なし店', 'price_min' => null, 'price_max' => null]);

        $this->actingAs($this->employee)->get(route('restaurants.index', ['sort' => 'price_asc']))
            ->assertSeeInOrder(['格安店', '高額店', '価格なし店']);
        $this->get(route('restaurants.index', ['sort' => 'price_desc']))
            ->assertSeeInOrder(['高額店', '格安店', '価格なし店']);
    }

    public function test_unknown_sort_is_rejected(): void
    {
        $this->actingAs($this->employee)
            ->get(route('restaurants.index', ['sort' => 'name; drop table restaurants']))
            ->assertSessionHasErrors('sort');
    }

    public function test_thirty_restaurants_per_page_and_filters_survive_paging(): void
    {
        Restaurant::factory()->count(31)->create(['is_healthy_lunch_eligible' => true]);

        $first = $this->actingAs($this->employee)
            ->get(route('restaurants.index', ['healthy_lunch' => 1, 'sort' => 'price_asc']));
        $first->assertOk()->assertViewHas('restaurants', fn ($page) => $page->count() === 30 && $page->total() === 31);
        $first->assertSee('healthy_lunch=1', false)->assertSee('page=2', false);

        $this->get(route('restaurants.index', ['healthy_lunch' => 1, 'page' => 2]))
            ->assertViewHas('restaurants', fn ($page) => $page->count() === 1);
    }

    public function test_restaurant_name_is_escaped(): void
    {
        Restaurant::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($this->employee)->get(route('restaurants.index'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_reset_link_points_to_unfiltered_list(): void
    {
        $this->actingAs($this->employee)->get(route('restaurants.index', ['keyword' => 'x']))
            ->assertSee('href="'.route('restaurants.index').'"', false)
            ->assertSee('検索・絞り込み解除');
    }

    public function test_recommendations_pick_three_healthy_lunch_restaurants_and_stay_stable_for_the_day(): void
    {
        Restaurant::factory()->healthyLunch()->count(5)->create();
        Restaurant::factory()->count(3)->create();

        $this->actingAs($this->employee)->get(route('restaurants.index'))->assertSee('今日のおすすめ');

        $first = DailyRecommendation::where('user_id', $this->employee->id)->orderBy('display_order')->get();
        $this->assertCount(3, $first);
        $this->assertSame([1, 2, 3], $first->pluck('display_order')->all());
        $this->assertSame(3, $first->pluck('restaurant_id')->unique()->count());
        $this->assertSame(
            3,
            Restaurant::whereIn('id', $first->pluck('restaurant_id'))->where('is_healthy_lunch_eligible', true)->count(),
        );

        $this->get(route('restaurants.index'));
        $this->assertSame(
            $first->pluck('restaurant_id')->all(),
            DailyRecommendation::where('user_id', $this->employee->id)->orderBy('display_order')->pluck('restaurant_id')->all(),
        );
    }

    public function test_recommendation_card_shows_the_average_rating_and_favorite_star_even_when_not_on_the_list_page(): void
    {
        $restaurant = Restaurant::factory()->healthyLunch()->create(['name' => 'おすすめの店']);
        Review::factory()->for($restaurant)->create(['rating' => 5]);
        Review::factory()->for($restaurant)->create(['rating' => 4]);
        Favorite::factory()->create(['user_id' => $this->employee->id, 'restaurant_id' => $restaurant->id]);

        // 絞り込みで、おすすめの店舗が一覧のページに含まれない状態にする
        $this->actingAs($this->employee)->get(route('restaurants.index', ['keyword' => '該当なし']))
            ->assertSee('今日のおすすめ')
            ->assertSee('おすすめの店')
            ->assertSee('評価 4.5')
            ->assertSee('aria-label="お気に入り"', false)
            ->assertSee('条件に合う店舗がありません。');
    }

    public function test_recommendations_are_made_per_user_and_per_japan_date(): void
    {
        Restaurant::factory()->healthyLunch()->count(3)->create();
        $other = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->travelTo('2026-12-02 14:59:00'); // 日本時間 23:59
        $this->actingAs($this->employee)->get(route('restaurants.index'));
        $this->actingAs($other)->get(route('restaurants.index'));

        $this->travelTo('2026-12-02 15:00:00'); // 日本時間 翌日 00:00
        $this->actingAs($this->employee)->get(route('restaurants.index'));

        $this->assertSame(3, DailyRecommendation::where('user_id', $this->employee->id)->where('recommendation_date', '2026-12-02')->count());
        $this->assertSame(3, DailyRecommendation::where('user_id', $this->employee->id)->where('recommendation_date', '2026-12-03')->count());
        $this->assertSame(3, DailyRecommendation::where('user_id', $other->id)->count());
    }

    public function test_recommendations_skip_a_restaurant_deleted_after_selection(): void
    {
        $restaurants = Restaurant::factory()->healthyLunch()->count(3)->create();
        $this->actingAs($this->employee)->get(route('restaurants.index'));

        $restaurants->first()->delete();

        $this->assertCount(2, DailyRecommendation::todayFor($this->employee));
    }

    public function test_no_recommendation_section_without_healthy_lunch_restaurants(): void
    {
        Restaurant::factory()->create();

        $this->actingAs($this->employee)->get(route('restaurants.index'))
            ->assertDontSee('今日のおすすめ');
        $this->assertDatabaseCount('daily_recommendations', 0);
    }
}
