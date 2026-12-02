<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Receipt;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class RestaurantEditTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private Restaurant $restaurant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->employee = User::factory()->create(['is_initial_setup_completed' => true]);
        $this->restaurant = Restaurant::factory()->create([
            'created_by' => $this->employee->id,
            'name' => '元の店',
            'address' => '元の住所',
            'price_min' => 500,
            'price_max' => 900,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => '新しい店名',
            'address' => '新しい住所',
            'genres' => [$this->restaurant->genre_id_1],
        ], $overrides);
    }

    private function storePhoto(string $column): string
    {
        $path = $this->fakeImage($column.'.jpg')->store('restaurants', 'public');
        $this->restaurant->forceFill([$column => $path])->save();

        return $path;
    }

    public function test_form_is_prefilled_with_the_current_values(): void
    {
        $curry = Genre::factory()->create(['name' => 'カレー']);
        $this->restaurant->update(['genre_id_2' => $curry->id, 'phone_number' => '03-0000-0000', 'closed_days' => '日曜']);
        $path = $this->storePhoto('store_image');

        $this->actingAs($this->employee)->get(route('restaurants.edit', $this->restaurant))
            ->assertOk()
            ->assertSee('value="元の店"', false)
            ->assertSee('value="元の住所"', false)
            ->assertSee('value="03-0000-0000"', false)
            ->assertSee('value="日曜"', false)
            ->assertSee('value="500"', false)
            ->assertSee('value="'.$curry->id.'" checked', false)
            ->assertSee('storage/'.$path, false)
            ->assertSee('name="remove_store_image"', false)
            ->assertSee('編集する')
            ->assertSee('削除する')
            ->assertSee('「元の店」を削除しますか？');
    }

    public function test_only_the_registering_employee_can_open_edit_update_and_delete(): void
    {
        $other = User::factory()->create(['is_initial_setup_completed' => true]);
        $this->actingAs($other);

        $this->get(route('restaurants.edit', $this->restaurant))->assertForbidden();
        $this->put(route('restaurants.update', $this->restaurant), $this->payload())->assertForbidden();
        // 入力に不備があっても、権限の確認が先に行われる
        $this->put(route('restaurants.update', $this->restaurant), ['name' => ''])->assertForbidden();
        $this->delete(route('restaurants.destroy', $this->restaurant))->assertForbidden();

        $fresh = $this->restaurant->fresh();
        $this->assertSame('元の店', $fresh->name);
        $this->assertNull($fresh->deleted_at);
    }

    public function test_guest_and_admin_are_turned_away(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_initial_setup_completed' => true]);

        $this->get(route('restaurants.edit', $this->restaurant))->assertRedirect(route('login'));
        $this->delete(route('restaurants.destroy', $this->restaurant))->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('restaurants.edit', $this->restaurant))->assertRedirect(route('home'));
        $this->actingAs($admin)->delete(route('restaurants.destroy', $this->restaurant))->assertRedirect(route('home'));

        $this->assertNull($this->restaurant->fresh()->deleted_at);
    }

    public function test_update_changes_the_fields_and_reassigns_genre_slots(): void
    {
        $curry = Genre::factory()->create(['display_order' => 1]);
        $sushi = Genre::factory()->create(['display_order' => 2]);
        $this->restaurant->update(['genre_id_2' => $sushi->id, 'genre_id_3' => $curry->id]);

        $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
            'phone_number' => '03-9999-9999',
            'closed_days' => '月曜',
            'price_min' => 700,
            'price_max' => 1200,
            'genres' => [$sushi->id],
        ]))->assertRedirect(route('restaurants.index'))->assertSessionHas('status');

        $fresh = $this->restaurant->fresh();
        $this->assertSame('新しい店名', $fresh->name);
        $this->assertSame('新しい住所', $fresh->address);
        $this->assertSame('03-9999-9999', $fresh->phone_number);
        $this->assertSame('月曜', $fresh->closed_days);
        $this->assertSame(700, $fresh->price_min);
        $this->assertSame(1200, $fresh->price_max);
        $this->assertSame([$sushi->id], $fresh->genreIds());
        $this->assertNull($fresh->genre_id_2);
        $this->assertNull($fresh->genre_id_3);
        $this->assertSame($this->employee->id, $fresh->created_by);
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        $this->restaurant->update(['phone_number' => '03-0000-0000', 'closed_days' => '日曜']);

        $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
            'phone_number' => '',
            'closed_days' => '',
            'price_min' => '',
            'price_max' => '',
        ]));

        $fresh = $this->restaurant->fresh();
        $this->assertNull($fresh->phone_number);
        $this->assertNull($fresh->closed_days);
        $this->assertNull($fresh->price_min);
        $this->assertNull($fresh->price_max);
    }

    public function test_allowance_and_registrant_cannot_be_changed_by_the_registering_employee(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
            'is_healthy_lunch_eligible' => 1,
            'created_by' => $other->id,
        ]));

        $fresh = $this->restaurant->fresh();
        $this->assertFalse($fresh->is_healthy_lunch_eligible);
        $this->assertSame($this->employee->id, $fresh->created_by);
    }

    public function test_invalid_update_changes_nothing_and_shows_messages(): void
    {
        $this->actingAs($this->employee)
            ->from(route('restaurants.edit', $this->restaurant))
            ->put(route('restaurants.update', $this->restaurant), ['name' => '', 'address' => '', 'genres' => []])
            ->assertRedirect(route('restaurants.edit', $this->restaurant))
            ->assertSessionHasErrors([
                'name' => '店舗名を入力してください。',
                'address' => '住所を入力してください。',
                'genres' => 'ジャンルを選択してください。',
            ]);

        $this->assertSame('元の店', $this->restaurant->fresh()->name);
    }

    public function test_new_photo_replaces_the_old_one_and_removes_its_file(): void
    {
        $oldStore = $this->storePhoto('store_image');
        $keptFood = $this->storePhoto('food_image_2');

        $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
            'store_image' => $this->fakeImage('new.jpg'),
        ]))->assertRedirect(route('restaurants.index'));

        $fresh = $this->restaurant->fresh();
        $this->assertNotSame($oldStore, $fresh->store_image);
        Storage::disk('public')->assertExists($fresh->store_image);
        Storage::disk('public')->assertMissing($oldStore);
        // 触っていない写真はそのまま残る
        $this->assertSame($keptFood, $fresh->food_image_2);
        Storage::disk('public')->assertExists($keptFood);
    }

    public function test_photo_can_be_removed_with_the_cross_button(): void
    {
        $store = $this->storePhoto('store_image');
        $food = $this->storePhoto('food_image_1');

        $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
            'remove_store_image' => 1,
        ]))->assertRedirect(route('restaurants.index'));

        $fresh = $this->restaurant->fresh();
        $this->assertNull($fresh->store_image);
        Storage::disk('public')->assertMissing($store);
        $this->assertSame($food, $fresh->food_image_1);
        Storage::disk('public')->assertExists($food);
    }

    public function test_photo_can_be_added_to_an_empty_slot(): void
    {
        $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
            'food_image_4' => $this->fakeImage('food.png'),
        ]));

        $path = $this->restaurant->fresh()->food_image_4;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_invalid_photo_keeps_everything_as_it_was(): void
    {
        $old = $this->storePhoto('store_image');

        $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
            'store_image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            'remove_food_image_1' => 1,
        ]))->assertSessionHasErrors('store_image');

        $this->assertSame($old, $this->restaurant->fresh()->store_image);
        Storage::disk('public')->assertExists($old);
        $this->assertSame('元の店', $this->restaurant->fresh()->name);
    }

    public function test_old_photo_is_kept_and_new_photo_removed_when_saving_fails(): void
    {
        $old = $this->storePhoto('store_image');
        Restaurant::updating(function () {
            throw new RuntimeException('保存に失敗');
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->employee)->put(route('restaurants.update', $this->restaurant), $this->payload([
                'store_image' => $this->fakeImage('new.jpg'),
            ]));
            $this->fail('例外が発生しませんでした。');
        } catch (RuntimeException) {
            // 想定どおり
        }

        $this->assertSame([$old], Storage::disk('public')->allFiles());
        $this->assertSame($old, $this->restaurant->fresh()->store_image);
    }

    public function test_delete_is_logical_and_keeps_related_history_and_photos(): void
    {
        $photo = $this->storePhoto('store_image');
        $review = Review::factory()->for($this->restaurant)->create();
        $receipt = Receipt::factory()->for($this->restaurant)->create();

        $this->actingAs($this->employee)->delete(route('restaurants.destroy', $this->restaurant))
            ->assertRedirect(route('restaurants.index'))
            ->assertSessionHas('status');

        $this->assertNull(Restaurant::find($this->restaurant->id));
        $this->assertNotNull(Restaurant::withTrashed()->find($this->restaurant->id)->deleted_at);
        $this->assertNotNull(Review::find($review->id));
        $this->assertSame($this->restaurant->id, $receipt->fresh()->restaurant_id);
        $this->assertSame('元の店', $receipt->fresh()->restaurant->name);
        Storage::disk('public')->assertExists($photo);
    }

    public function test_deleted_restaurant_disappears_from_the_list_and_cannot_be_opened(): void
    {
        $this->actingAs($this->employee)->delete(route('restaurants.destroy', $this->restaurant));

        $this->get(route('restaurants.index'))->assertDontSee('元の店');
        $this->get(route('restaurants.show', $this->restaurant->id))->assertNotFound();
        $this->get(route('restaurants.edit', $this->restaurant->id))->assertNotFound();
        $this->put(route('restaurants.update', $this->restaurant->id), $this->payload())->assertNotFound();
        $this->delete(route('restaurants.destroy', $this->restaurant->id))->assertNotFound();
    }

    public function test_status_message_is_shown_on_the_list_after_saving(): void
    {
        $this->actingAs($this->employee)
            ->followingRedirects()
            ->put(route('restaurants.update', $this->restaurant), $this->payload())
            ->assertSee('店舗情報を更新しました。');
    }
}
