<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employee = User::factory()->create(['is_initial_setup_completed' => true]);
    }

    public function test_employee_can_add_and_remove_a_favorite(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->actingAs($this->employee)
            ->post(route('restaurants.favorite.store', $restaurant))
            ->assertRedirect(route('restaurants.show', $restaurant));
        $this->assertDatabaseHas('favorites', ['user_id' => $this->employee->id, 'restaurant_id' => $restaurant->id]);

        $this->delete(route('restaurants.favorite.destroy', $restaurant))
            ->assertRedirect(route('restaurants.show', $restaurant));
        $this->assertDatabaseMissing('favorites', ['user_id' => $this->employee->id, 'restaurant_id' => $restaurant->id]);
    }

    public function test_adding_twice_keeps_one_row_and_removing_twice_is_harmless(): void
    {
        $restaurant = Restaurant::factory()->create();

        $this->actingAs($this->employee);
        $this->post(route('restaurants.favorite.store', $restaurant));
        $this->post(route('restaurants.favorite.store', $restaurant))->assertRedirect();
        $this->assertSame(1, Favorite::where('restaurant_id', $restaurant->id)->count());

        $this->delete(route('restaurants.favorite.destroy', $restaurant));
        $this->delete(route('restaurants.favorite.destroy', $restaurant))->assertRedirect();
        $this->assertSame(0, Favorite::where('restaurant_id', $restaurant->id)->count());
    }

    public function test_removing_does_not_touch_other_users_favorites(): void
    {
        $restaurant = Restaurant::factory()->create();
        $other = Favorite::factory()->create(['restaurant_id' => $restaurant->id]);
        Favorite::factory()->create(['user_id' => $this->employee->id, 'restaurant_id' => $restaurant->id]);

        $this->actingAs($this->employee)->delete(route('restaurants.favorite.destroy', $restaurant));

        $this->assertDatabaseHas('favorites', ['user_id' => $other->user_id, 'restaurant_id' => $restaurant->id]);
        $this->assertSame(1, Favorite::count());
    }

    public function test_guest_and_admin_cannot_change_favorites(): void
    {
        $restaurant = Restaurant::factory()->create();
        $admin = User::factory()->create(['role' => 'admin', 'is_initial_setup_completed' => true]);

        $this->post(route('restaurants.favorite.store', $restaurant))->assertRedirect(route('login'));
        $this->actingAs($admin)->post(route('restaurants.favorite.store', $restaurant))->assertRedirect(route('home'));

        $this->assertSame(0, Favorite::count());
    }

    public function test_deleted_restaurant_cannot_be_favorited(): void
    {
        $restaurant = Restaurant::factory()->create();
        $restaurant->delete();

        $this->actingAs($this->employee)
            ->post(route('restaurants.favorite.store', $restaurant->id))
            ->assertNotFound();
        $this->assertSame(0, Favorite::count());
    }
}
