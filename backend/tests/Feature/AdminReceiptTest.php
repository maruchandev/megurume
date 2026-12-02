<?php

namespace Tests\Feature;

use App\Models\Receipt;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\ReceiptImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function employee(array $attributes = []): User
    {
        return User::factory()->create(['role' => 'employee', 'is_initial_setup_completed' => true] + $attributes);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $receipt = Receipt::factory()->create();

        $this->get(route('admin.receipts.index'))->assertRedirect(route('login'));
        $this->get(route('admin.receipts.show', $receipt))->assertRedirect(route('login'));
        $this->post(route('admin.receipts.approve', $receipt))->assertRedirect(route('login'));
    }

    public function test_employee_cannot_use_any_admin_receipt_route(): void
    {
        $receipt = Receipt::factory()->create();
        $employee = $this->employee();

        $this->actingAs($employee)->get(route('admin.receipts.index'))->assertRedirect(route('home'));
        $this->actingAs($employee)->get(route('admin.receipts.show', $receipt))->assertRedirect(route('home'));
        $this->actingAs($employee)->get(route('admin.receipts.image', $receipt))->assertRedirect(route('home'));
        $this->actingAs($employee)->post(route('admin.receipts.approve', $receipt))->assertRedirect(route('home'));
        $this->actingAs($employee)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => 'x'])->assertRedirect(route('home'));

        $this->assertSame(Receipt::STATUS_PENDING, $receipt->fresh()->status);
    }

    public function test_index_lists_newest_receipt_date_first_with_ten_per_page(): void
    {
        foreach (range(1, 12) as $day) {
            Receipt::factory()->create(['receipt_date' => sprintf('2026-11-%02d', $day)]);
        }

        $response = $this->actingAs($this->admin())->get(route('admin.receipts.index'));

        $response->assertOk()->assertSeeInOrder(['2026/11/12', '2026/11/11', '2026/11/03']);
        $response->assertDontSee('2026/11/02');
        $this->actingAs($this->admin())->get(route('admin.receipts.index', ['page' => 2]))
            ->assertSee('2026/11/02')->assertSee('2026/11/01');
    }

    public function test_index_filters_by_date_range_and_status_and_keeps_filters_in_page_links(): void
    {
        Receipt::factory()->create(['receipt_date' => '2026-11-01']);
        Receipt::factory()->create(['receipt_date' => '2026-11-10']);
        Receipt::factory()->rejected()->create(['receipt_date' => '2026-11-10']);
        Receipt::factory()->approved()->create(['receipt_date' => '2026-11-20']);

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.index', ['date_from' => '2026-11-05', 'date_to' => '2026-11-15']))
            ->assertOk()->assertDontSee('2026/11/01')->assertDontSee('2026/11/20')->assertSee('2026/11/10');

        // 片方だけでも絞り込める
        $this->actingAs($admin)->get(route('admin.receipts.index', ['date_from' => '2026-11-15']))
            ->assertOk()->assertSee('2026/11/20')->assertDontSee('2026/11/10');

        $this->actingAs($admin)->get(route('admin.receipts.index', ['status' => Receipt::STATUS_APPROVED]))
            ->assertOk()->assertSee('2026/11/20')->assertDontSee('2026/11/10')->assertDontSee('2026/11/01');
    }

    public function test_index_page_links_keep_the_filters(): void
    {
        Receipt::factory()->count(11)->create();

        $this->actingAs($this->admin())->get(route('admin.receipts.index', ['status' => Receipt::STATUS_PENDING]))
            ->assertOk()->assertSee('status=pending', false);
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.index', ['date_from' => '2026-11-10', 'date_to' => '2026-11-01']))
            ->assertSessionHasErrors('date_to');
        $this->actingAs($admin)->get(route('admin.receipts.index', ['status' => 'unknown']))
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)->get(route('admin.receipts.index', ['date_from' => 'abc']))
            ->assertSessionHasErrors('date_from');
    }

    public function test_index_shows_a_message_when_there_is_no_receipt(): void
    {
        $this->actingAs($this->admin())->get(route('admin.receipts.index'))
            ->assertOk()->assertSee('該当する領収書はありません');
    }

    public function test_deleted_user_and_restaurant_receipts_are_still_shown_with_the_original_name(): void
    {
        $user = User::factory()->create(['full_name' => '削除 太郎']);
        $restaurant = Restaurant::factory()->create(['name' => '閉店した店']);
        $receipt = Receipt::factory()->create(['user_id' => $user->id, 'restaurant_id' => $restaurant->id]);
        $user->delete();
        $restaurant->delete();

        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.index'))->assertOk()->assertSee('削除 太郎');
        $this->actingAs($admin)->get(route('admin.receipts.show', $receipt))
            ->assertOk()->assertSee('削除 太郎')->assertSee('閉店した店');
    }

    public function test_show_displays_receipt_details_and_buttons_only_for_pending(): void
    {
        $restaurant = Restaurant::factory()->create(['name' => '確認テスト食堂']);
        $pending = Receipt::factory()->create(['restaurant_id' => $restaurant->id, 'amount' => 1200, 'receipt_date' => '2026-11-10']);
        $rejected = Receipt::factory()->rejected("金額が違います\n再提出してください")->create();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.show', $pending))
            ->assertOk()->assertSee('確認テスト食堂')->assertSee('1,200円')->assertSee('2026/11/10')
            ->assertSee('承認する')->assertSee('却下する');

        $this->actingAs($admin)->get(route('admin.receipts.show', $rejected))
            ->assertOk()->assertSee('金額が違います')->assertDontSee('承認する');
    }

    public function test_show_returns_404_for_missing_receipt(): void
    {
        $this->actingAs($this->admin())->get(route('admin.receipts.show', 999999))->assertNotFound();
    }

    public function test_image_is_served_from_private_disk_to_admin_only(): void
    {
        Storage::fake(ReceiptImages::DISK);
        Storage::disk(ReceiptImages::DISK)->put('receipts/a.png', 'png-bytes');
        $receipt = Receipt::factory()->create(['image_key' => 'receipts/a.png']);

        $this->actingAs($this->admin())->get(route('admin.receipts.image', $receipt))
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->employee())->get(route('admin.receipts.image', $receipt))
            ->assertRedirect(route('home'));
    }

    public function test_missing_image_shows_a_notice_and_image_route_is_404(): void
    {
        Storage::fake(ReceiptImages::DISK);
        $receipt = Receipt::factory()->create(['image_key' => 'receipts/none.png']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.receipts.show', $receipt))
            ->assertOk()->assertSee('画像を表示できません')->assertSee('承認する');
        $this->actingAs($admin)->get(route('admin.receipts.image', $receipt))->assertNotFound();
    }

    public function test_approve_saves_status_reviewer_and_time(): void
    {
        $admin = $this->admin();
        $receipt = Receipt::factory()->create();

        $this->actingAs($admin)->post(route('admin.receipts.approve', $receipt))
            ->assertRedirect(route('admin.receipts.index'))
            ->assertSessionHas('status', '領収書を承認しました。');

        $receipt->refresh();
        $this->assertSame(Receipt::STATUS_APPROVED, $receipt->status);
        $this->assertNull($receipt->rejection_comment);
        $this->assertSame($admin->id, $receipt->reviewed_by);
        $this->assertNotNull($receipt->reviewed_at);
    }

    public function test_reject_saves_comment_reviewer_and_time(): void
    {
        $admin = $this->admin();
        $receipt = Receipt::factory()->create();

        $this->actingAs($admin)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => '日付が読めません'])
            ->assertRedirect(route('admin.receipts.index'))
            ->assertSessionHas('status', '領収書を却下しました。');

        $receipt->refresh();
        $this->assertSame(Receipt::STATUS_REJECTED, $receipt->status);
        $this->assertSame('日付が読めません', $receipt->rejection_comment);
        $this->assertSame($admin->id, $receipt->reviewed_by);
        $this->assertNotNull($receipt->reviewed_at);
    }

    public function test_reject_requires_a_comment_up_to_500_characters_and_keeps_input(): void
    {
        $admin = $this->admin();
        $receipt = Receipt::factory()->create();
        $show = route('admin.receipts.show', $receipt);

        $this->actingAs($admin)->from($show)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => ''])
            ->assertRedirect($show)->assertSessionHasErrors(['rejection_comment' => '却下する理由を入力してください。']);

        $this->actingAs($admin)->from($show)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => str_repeat('あ', 501)])
            ->assertRedirect($show)->assertSessionHasErrors(['rejection_comment' => '却下する理由は500文字以内で入力してください。'])
            ->assertSessionHasInput('rejection_comment');

        $this->assertSame(Receipt::STATUS_PENDING, $receipt->fresh()->status);

        $this->actingAs($admin)->post(route('admin.receipts.reject', $receipt), ['rejection_comment' => str_repeat('あ', 500)])
            ->assertSessionHasNoErrors();
        $this->assertSame(Receipt::STATUS_REJECTED, $receipt->fresh()->status);
    }

    public function test_processed_receipts_cannot_be_changed_again(): void
    {
        $admin = $this->admin();
        $approved = Receipt::factory()->approved()->create();
        $rejected = Receipt::factory()->rejected('元の理由')->create();

        $this->actingAs($admin)->post(route('admin.receipts.reject', $approved), ['rejection_comment' => '後から却下'])
            ->assertRedirect(route('admin.receipts.show', $approved))
            ->assertSessionHas('error', 'この領収書はすでに処理済みです。');
        $this->actingAs($admin)->post(route('admin.receipts.approve', $rejected))
            ->assertSessionHas('error', 'この領収書はすでに処理済みです。');

        $this->assertSame(Receipt::STATUS_APPROVED, $approved->fresh()->status);
        $this->assertNull($approved->fresh()->rejection_comment);
        $this->assertSame(Receipt::STATUS_REJECTED, $rejected->fresh()->status);
        $this->assertSame('元の理由', $rejected->fresh()->rejection_comment);
    }

    public function test_second_review_does_not_overwrite_the_first_reviewer(): void
    {
        $first = $this->admin();
        $second = $this->admin();
        $receipt = Receipt::factory()->create();

        $this->actingAs($first)->post(route('admin.receipts.approve', $receipt));
        $this->actingAs($second)->post(route('admin.receipts.approve', $receipt));

        $this->assertSame($first->id, $receipt->fresh()->reviewed_by);
    }
}
