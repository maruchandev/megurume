<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_login_form_returns_to_login_without_attempting_authentication(): void
    {
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app['encrypter']) extends ValidateCsrfToken
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });
        $user = User::factory()->create(['failed_login_attempts' => 0]);

        $this->withSession(['_token' => 'current-token'])
            ->post(route('login.store'), [
                '_token' => 'expired-token',
                'employee_id' => $user->employee_id,
                'password' => 'wrong-password',
            ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['employee_id' => 'ログイン画面の有効期限が切れました。もう一度入力してください。'])
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
    }

    #[DataProvider('validBoundaryPasswords')]
    public function test_password_at_byte_limit_can_be_registered_and_used_to_log_in(string $password): void
    {
        $user = $this->registerWithPassword($password);

        $this->assertTrue(Hash::check($password, $user->password));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'employee_id' => $user->employee_id,
            'password' => $password,
        ])->assertRedirect(route('home'))->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('invalidPasswords')]
    public function test_unsupported_registration_password_is_rejected_without_changing_user(string $password): void
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);
        $original = $user->fresh()->getRawOriginal();

        $this->actingAs($user)->from(route('initial-setup'))
            ->put(route('initial-setup.update'), $this->registrationData($password))
            ->assertRedirect(route('initial-setup'))
            ->assertSessionHasErrors('password')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertSame($original, $user->fresh()->getRawOriginal());
    }

    #[DataProvider('invalidLoginPasswords')]
    public function test_unsupported_login_password_cannot_match_a_valid_prefix(
        string $storedPassword,
        string $submittedPassword
    ): void {
        $user = User::factory()->create([
            'password' => Hash::make($storedPassword),
            'is_initial_setup_completed' => true,
            'failed_login_attempts' => 0,
        ]);

        $this->from(route('login'))->post(route('login.store'), [
            'employee_id' => $user->employee_id,
            'password' => $submittedPassword,
        ])->assertRedirect(route('login'))->assertSessionHasErrors([
            'password' => '社員IDかパスワードが違います',
        ])->assertSessionMissing('_old_input.password');

        $this->assertGuest();
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
    }

    public function test_hash_shaped_input_is_hashed_as_the_chosen_password(): void
    {
        $differentPassword = 'different-secret';
        $chosenPassword = Hash::make($differentPassword);
        $user = $this->registerWithPassword($chosenPassword);

        $this->assertNotSame($chosenPassword, $user->password);
        $this->assertTrue(Hash::check($chosenPassword, $user->password));
        $this->assertFalse(Hash::check($differentPassword, $user->password));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->from(route('login'))->post(route('login.store'), [
            'employee_id' => $user->employee_id,
            'password' => $differentPassword,
        ])->assertRedirect(route('login'))->assertSessionHasErrors([
            'employee_id' => '社員IDかパスワードが違います',
        ]);
        $this->assertGuest();

        $this->post(route('login.store'), [
            'employee_id' => $user->employee_id,
            'password' => $chosenPassword,
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_difference_in_the_last_allowed_byte_is_rejected(): void
    {
        $user = $this->registerWithPassword(str_repeat('a', 71).'X');
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->from(route('login'))->post(route('login.store'), [
            'employee_id' => $user->employee_id,
            'password' => str_repeat('a', 71).'Y',
        ])->assertRedirect(route('login'))->assertSessionHasErrors([
            'employee_id' => '社員IDかパスワードが違います',
        ]);

        $this->assertGuest();
        $this->assertSame(1, $user->fresh()->failed_login_attempts);
    }

    public function test_five_failure_limit_still_blocks_correct_password(): void
    {
        $user = User::factory()->create(['failed_login_attempts' => 5]);

        $this->from(route('login'))->post(route('login.store'), [
            'employee_id' => $user->employee_id,
            'password' => 'password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors([
            'employee_id' => 'ログインが制限されています。管理者に連絡をしてください',
        ]);

        $this->assertGuest();
        $this->assertSame(5, $user->fresh()->failed_login_attempts);
    }

    public static function validBoundaryPasswords(): array
    {
        return [
            'ASCII: 72 bytes' => [str_repeat('a', 72)],
            'Japanese: 24 characters, 72 bytes' => [str_repeat('あ', 24)],
            'mixed: 26 characters, 72 bytes' => [str_repeat('あ', 23).'abc'],
        ];
    }

    public static function invalidPasswords(): array
    {
        return [
            'ASCII: 73 bytes' => [str_repeat('a', 73)],
            'Japanese: 25 characters, 75 bytes' => [str_repeat('あ', 25)],
            'mixed: 27 characters, 73 bytes' => [str_repeat('あ', 23).'abcd'],
            'NUL in middle' => ["abc\0def"],
            'NUL at start' => ["\0abcdef"],
            'NUL at end' => ["abcdef\0"],
        ];
    }

    public static function invalidLoginPasswords(): array
    {
        return [
            'ASCII suffix after byte limit' => [str_repeat('a', 72), str_repeat('a', 72).'X'],
            'Japanese suffix after byte limit' => [str_repeat('あ', 24), str_repeat('あ', 24).'X'],
            'mixed suffix after byte limit' => [str_repeat('あ', 23).'abc', str_repeat('あ', 23).'abcd'],
            'NUL in login password' => ['password', "password\0suffix"],
        ];
    }

    private function registerWithPassword(string $password): User
    {
        $user = User::factory()->create(['is_initial_setup_completed' => false]);

        $this->actingAs($user)->put(route('initial-setup.update'), $this->registrationData($password))
            ->assertRedirect(route('home'))->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->is_initial_setup_completed);

        return $user->fresh();
    }

    private function registrationData(string $password): array
    {
        return [
            'full_name_kana' => 'サトウタロウ',
            'phone_number' => '090-0000-0000',
            'username' => 'sataro',
            'password' => $password,
            'password_confirmation' => $password,
        ];
    }
}
