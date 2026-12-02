<?php

namespace Tests\Feature;

use App\Models\Genre;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class RestaurantStoreTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->employee = User::factory()->create(['is_initial_setup_completed' => true]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => '新しい店',
            'address' => '東京都港区1-2-3',
            'genres' => [Genre::factory()->create()->id],
        ], $overrides);
    }

    public function test_guest_admin_and_unregistered_employee_cannot_use_the_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_initial_setup_completed' => true]);
        $newcomer = User::factory()->create(['is_initial_setup_completed' => false]);

        $this->get(route('restaurants.create'))->assertRedirect(route('login'));
        $this->post(route('restaurants.store'), $this->payload())->assertRedirect(route('login'));
        $this->actingAs($admin)->get(route('restaurants.create'))->assertRedirect(route('home'));
        $this->actingAs($admin)->post(route('restaurants.store'), $this->payload())->assertRedirect(route('home'));
        $this->actingAs($newcomer)->post(route('restaurants.store'), $this->payload())->assertRedirect(route('initial-setup'));

        $this->assertSame(0, Restaurant::count());
    }

    public function test_form_lists_every_genre_and_every_photo_field(): void
    {
        Genre::factory()->create(['name' => '寿司']);
        Genre::factory()->create(['name' => 'カレー']);

        $this->actingAs($this->employee)->get(route('restaurants.create'))
            ->assertOk()
            ->assertSee('寿司')
            ->assertSee('カレー')
            ->assertSee('name="genres[]"', false)
            ->assertSee('name="store_image"', false)
            ->assertSee('name="food_image_5"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('登録する')
            ->assertSee('キャンセル');
    }

    public function test_employee_can_register_a_restaurant(): void
    {
        $curry = Genre::factory()->create(['name' => 'カレー', 'display_order' => 2]);
        $sushi = Genre::factory()->create(['name' => '寿司', 'display_order' => 1]);

        $this->actingAs($this->employee)->post(route('restaurants.store'), [
            'name' => '新しい店',
            'address' => '東京都港区1-2-3',
            'phone_number' => '03-1234-5678',
            'closed_days' => '水曜',
            'price_min' => 800,
            'price_max' => 1500,
            // 送信順に関わらず、ジャンルマスタの表示順でジャンル1から保存する
            'genres' => [$curry->id, $sushi->id],
        ])->assertRedirect(route('restaurants.index'))->assertSessionHas('status');

        $restaurant = Restaurant::firstOrFail();
        $this->assertSame('新しい店', $restaurant->name);
        $this->assertSame('東京都港区1-2-3', $restaurant->address);
        $this->assertSame('03-1234-5678', $restaurant->phone_number);
        $this->assertSame('水曜', $restaurant->closed_days);
        $this->assertSame(800, $restaurant->price_min);
        $this->assertSame(1500, $restaurant->price_max);
        $this->assertSame($this->employee->id, $restaurant->created_by);
        $this->assertSame([$sushi->id, $curry->id], $restaurant->genreIds());
        $this->assertNull($restaurant->genre_id_3);
        $this->assertNull($restaurant->store_image);
    }

    public function test_optional_fields_can_be_left_empty(): void
    {
        $this->actingAs($this->employee)->post(route('restaurants.store'), $this->payload([
            'phone_number' => '',
            'closed_days' => '',
            'price_min' => '',
            'price_max' => '',
        ]))->assertRedirect(route('restaurants.index'));

        $restaurant = Restaurant::firstOrFail();
        $this->assertNull($restaurant->phone_number);
        $this->assertNull($restaurant->closed_days);
        $this->assertNull($restaurant->price_min);
        $this->assertNull($restaurant->price_max);
    }

    public function test_registrant_and_allowance_cannot_be_set_from_the_form(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->employee)->post(route('restaurants.store'), $this->payload([
            'created_by' => $other->id,
            'is_healthy_lunch_eligible' => 1,
        ]));

        $restaurant = Restaurant::firstOrFail();
        $this->assertSame($this->employee->id, $restaurant->created_by);
        $this->assertFalse($restaurant->is_healthy_lunch_eligible);
    }

    public function test_required_fields_show_japanese_messages(): void
    {
        $this->actingAs($this->employee)
            ->from(route('restaurants.create'))
            ->post(route('restaurants.store'), ['name' => '', 'address' => ''])
            ->assertRedirect(route('restaurants.create'))
            ->assertSessionHasErrors([
                'name' => '店舗名を入力してください。',
                'address' => '住所を入力してください。',
                'genres' => 'ジャンルを選択してください。',
            ]);

        $this->assertSame(0, Restaurant::count());
    }

    public function test_input_is_kept_and_errors_are_shown_after_a_failed_submit(): void
    {
        $this->actingAs($this->employee)
            ->from(route('restaurants.create'))
            ->post(route('restaurants.store'), ['name' => '入力途中の店', 'address' => '']);

        $this->get(route('restaurants.create'))
            ->assertSee('value="入力途中の店"', false)
            ->assertSee('住所を入力してください。');
    }

    public function test_text_length_limits(): void
    {
        $this->actingAs($this->employee)->post(route('restaurants.store'), $this->payload([
            'name' => str_repeat('あ', 151),
            'address' => str_repeat('あ', 256),
            'closed_days' => str_repeat('あ', 101),
            'phone_number' => str_repeat('1', 21),
        ]))->assertSessionHasErrors([
            'name' => '店舗名は150文字以内で入力してください。',
            'address' => '住所は255文字以内で入力してください。',
            'closed_days' => '店休日は100文字以内で入力してください。',
            'phone_number' => '電話番号は20文字以内で入力してください。',
        ]);
    }

    public function test_phone_number_accepts_digits_hyphens_and_parentheses_only(): void
    {
        $this->actingAs($this->employee)
            ->post(route('restaurants.store'), $this->payload(['phone_number' => '03(1234)5678']))
            ->assertSessionHasNoErrors();

        $this->post(route('restaurants.store'), $this->payload(['phone_number' => '電話しないで']))
            ->assertSessionHasErrors(['phone_number' => '電話番号は数字・ハイフン・括弧で入力してください。']);
    }

    public function test_price_range_must_be_whole_numbers_with_max_not_below_min(): void
    {
        $this->actingAs($this->employee);

        $this->post(route('restaurants.store'), $this->payload(['price_min' => 1500, 'price_max' => 1000]))
            ->assertSessionHasErrors(['price_max' => '価格帯の最大値は最低値以上にしてください。']);
        $this->post(route('restaurants.store'), $this->payload(['price_min' => -1]))
            ->assertSessionHasErrors('price_min');
        $this->post(route('restaurants.store'), $this->payload(['price_min' => 'abc']))
            ->assertSessionHasErrors('price_min');
        $this->post(route('restaurants.store'), $this->payload(['price_max' => 1000001]))
            ->assertSessionHasErrors('price_max');

        $this->assertSame(0, Restaurant::count());
    }

    public function test_price_may_have_only_one_side_or_equal_values(): void
    {
        $this->actingAs($this->employee);

        $this->post(route('restaurants.store'), $this->payload(['price_min' => 1000]))->assertSessionHasNoErrors();
        $this->post(route('restaurants.store'), $this->payload(['price_max' => 1000]))->assertSessionHasNoErrors();
        $this->post(route('restaurants.store'), $this->payload(['price_min' => 1000, 'price_max' => 1000]))->assertSessionHasNoErrors();

        $this->assertSame(3, Restaurant::count());
    }

    public function test_up_to_five_genres_can_be_chosen(): void
    {
        $genres = Genre::factory()->count(6)->create();
        $this->actingAs($this->employee);

        $this->post(route('restaurants.store'), $this->payload(['genres' => $genres->take(5)->pluck('id')->all()]))
            ->assertSessionHasNoErrors();
        $this->assertCount(5, Restaurant::firstOrFail()->genreIds());

        $this->post(route('restaurants.store'), $this->payload(['genres' => $genres->pluck('id')->all()]))
            ->assertSessionHasErrors(['genres' => 'ジャンルは5つまで選択できます。']);
    }

    public function test_unknown_or_duplicated_genres_are_rejected(): void
    {
        $genre = Genre::factory()->create();
        $this->actingAs($this->employee);

        $this->post(route('restaurants.store'), $this->payload(['genres' => [9999]]))
            ->assertSessionHasErrors('genres.0');
        $this->post(route('restaurants.store'), $this->payload(['genres' => [$genre->id, $genre->id]]))
            ->assertSessionHasErrors('genres.0');
        $this->post(route('restaurants.store'), $this->payload(['genres' => 'abc']))
            ->assertSessionHasErrors('genres');

        $this->assertSame(0, Restaurant::count());
    }

    public function test_form_still_renders_after_genres_were_sent_as_a_non_array(): void
    {
        // ジャンルが1件もないと、ジャンルの選択肢を描画する処理が動かない
        Genre::factory()->create();

        $this->actingAs($this->employee)
            ->from(route('restaurants.create'))
            ->post(route('restaurants.store'), ['name' => '店', 'address' => '住所', 'genres' => 'abc'])
            ->assertRedirect(route('restaurants.create'))
            ->assertSessionHasErrors('genres');

        // 入力値を戻して再表示しても、エラー画面（500）にならない
        $this->get(route('restaurants.create'))->assertOk()->assertSee('value="店"', false);
    }

    public function test_photos_are_stored_and_their_paths_saved(): void
    {
        $this->actingAs($this->employee)->post(route('restaurants.store'), $this->payload([
            'store_image' => $this->fakeImage('store.jpg'),
            'food_image_1' => $this->fakeImage('food1.png'),
            'food_image_5' => $this->fakeImage('food5.jpg'),
        ]))->assertRedirect(route('restaurants.index'));

        $restaurant = Restaurant::firstOrFail();
        foreach (['store_image', 'food_image_1', 'food_image_5'] as $column) {
            $this->assertStringStartsWith('restaurants/', $restaurant->{$column});
            Storage::disk('public')->assertExists($restaurant->{$column});
        }
        $this->assertNull($restaurant->food_image_2);
        $this->assertCount(3, Storage::disk('public')->allFiles());
        // 元のファイル名は使わず、重複しない名前で保存する
        $this->assertStringNotContainsString('store', $restaurant->store_image);
    }

    public function test_only_jpg_and_png_images_up_to_5mb_are_accepted(): void
    {
        $this->actingAs($this->employee);

        $this->post(route('restaurants.store'), $this->payload([
            'store_image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ]))->assertSessionHasErrors(['store_image' => '店舗写真はjpgまたはpngの画像を選択してください。']);

        $this->post(route('restaurants.store'), $this->payload([
            'food_image_2' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml'),
        ]))->assertSessionHasErrors('food_image_2');

        $this->post(route('restaurants.store'), $this->payload([
            'food_image_1' => $this->fakeImage('big.jpg')->size(5121),
        ]))->assertSessionHasErrors(['food_image_1' => '料理写真1は5MB以下の画像を選択してください。']);

        $this->post(route('restaurants.store'), $this->payload([
            'food_image_1' => $this->fakeImage('ok.jpg')->size(5120),
        ]))->assertSessionHasNoErrors();
    }

    public function test_rejected_input_stores_no_photo(): void
    {
        $this->actingAs($this->employee)->post(route('restaurants.store'), [
            'name' => '',
            'address' => '',
            'store_image' => $this->fakeImage('store.jpg'),
        ]);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_photos_are_removed_when_saving_to_the_database_fails(): void
    {
        Restaurant::creating(function () {
            throw new RuntimeException('保存に失敗');
        });

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->employee)->post(route('restaurants.store'), $this->payload([
                'store_image' => $this->fakeImage('store.jpg'),
                'food_image_1' => $this->fakeImage('food.jpg'),
            ]));
            $this->fail('例外が発生しませんでした。');
        } catch (RuntimeException) {
            // 想定どおり
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(0, Restaurant::count());
    }
}
