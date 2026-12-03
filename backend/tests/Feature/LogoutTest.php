<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_clears_session_and_blocks_protected_pages(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => true]);

        $this->post('/login', [
            'employee_id' => $user->employee_id,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="メグルメのホーム"', false)
            ->assertSee('マイページ')
            ->assertSee('領収書提出一覧')
            ->assertDontSee('ユーザー一覧')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee($user->employee_id)
            ->assertDontSee($user->password, false);

        $session = app('session')->driver();
        $oldSessionId = $session->getId();
        $oldToken = $session->token();

        $this->withSession(['logout_probe' => 'remove-this'])
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('logout_probe');

        $this->assertGuest();
        $this->assertNotSame($oldSessionId, $session->getId());
        $this->assertNotSame($oldToken, $session->token());
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('initial-setup'))->assertRedirect(route('login'));

        $this->post('/login', [
            'employee_id' => $user->employee_id,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_log_out(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_initial_setup_completed' => true,
        ]);

        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('管理者ホーム：ログイン成功')
            ->assertSee('ユーザー一覧')
            ->assertSee('領収書提出一覧')
            ->assertDontSee('マイページ')
            ->assertSee('ログアウト');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_incomplete_employee_can_log_out_from_initial_setup(): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);

        $this->actingAs($user)->get(route('home'))
            ->assertRedirect(route('initial-setup'));

        $this->get(route('initial-setup'))
            ->assertOk()
            ->assertSee('ログアウト')
            ->assertDontSee('マイページ')
            ->assertDontSee('領収書提出一覧')
            ->assertDontSee($user->password, false);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_get_request_does_not_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/logout')->assertStatus(405);

        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout_requires_a_valid_csrf_token(): void
    {
        // Laravelがテスト中に省略するCSRFチェックを、このケースでは有効にする。
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app['encrypter']) extends ValidateCsrfToken
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });

        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['_token' => 'valid-logout-token'])
            ->post(route('logout'), ['_token' => 'incorrect-token'])
            ->assertStatus(419);

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'), ['_token' => 'valid-logout-token'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
