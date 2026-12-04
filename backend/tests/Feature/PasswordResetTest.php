<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_locked_employee_can_reset_once_and_log_in_with_the_new_password(): void
    {
        $employee = User::factory()->create([
            'password' => 'old-password',
            'failed_login_attempts' => 5,
            'is_initial_setup_completed' => true,
        ]);
        $this->post(route('login.store'), [
            'employee_id' => $employee->employee_id, 'password' => 'old-password',
        ])->assertSessionHasErrors('employee_id');
        $this->assertGuest();

        $link = $this->issueLink($employee);
        $token = basename($link);

        [, $rawToken] = explode('|', Crypt::decryptString(strtr($token, '-_', '+/')), 2);
        $storedToken = DB::table('password_reset_tokens')->where('email', $employee->email)->value('token');
        $this->assertTrue(Hash::check($rawToken, $storedToken));
        $this->assertStringNotContainsString($employee->email, $link);

        $this->get($link)->assertOk()->assertSee('再設定する')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->post(route('password.update'), [
            'token' => $token,
            'password' => 'new-password',
            'password_confirmation' => 'different',
        ])->assertRedirect(route('password.reset', ['token' => $token]))
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.token');
        $this->assertSame(5, $employee->fresh()->failed_login_attempts);

        $data = ['token' => $token, 'password' => '1234', 'password_confirmation' => '1234'];
        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('パスワードを再設定しました。');
        $this->assertTrue(Hash::check('1234', $employee->fresh()->password));
        $this->assertSame(0, $employee->fresh()->failed_login_attempts);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);

        $this->get($link)->assertGone();
        $this->post(route('password.update'), $data)->assertSessionHasErrors('password_reset');

        $this->post(route('login.store'), [
            'employee_id' => $employee->employee_id, 'password' => '1234',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_expired_link_and_deleted_employee_cannot_reset_the_password(): void
    {
        config(['auth.passwords.users.expire' => 60]);
        $expired = User::factory()->create(['failed_login_attempts' => 5]);
        $deleted = User::factory()->create();
        $expiredLink = $this->issueLink($expired);
        $this->travel(61)->minutes();
        $deletedLink = $this->issueLink($deleted);
        $deleted->delete();

        foreach ([$expiredLink, $deletedLink] as $link) {
            $this->get($link)->assertGone();
            $this->post(route('password.update'), [
                'token' => basename($link),
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertSessionHasErrors('password_reset');
        }
        $this->assertSame($expired->password, $expired->fresh()->password);
        $this->assertSame(5, $expired->fresh()->failed_login_attempts);
        $this->assertSame($deleted->password, User::withTrashed()->findOrFail($deleted->id)->password);
    }

    public function test_cancelled_delivery_discards_the_token_after_the_issuance_transaction_ends(): void
    {
        config(['mail.default' => 'array']);
        $employee = User::factory()->create();
        $transactionLevel = DB::transactionLevel();
        Event::listen(MessageSending::class, function () use ($transactionLevel): bool {
            $this->assertSame($transactionLevel, DB::transactionLevel());

            return false;
        });

        try {
            app(PasswordResetService::class)->sendLink($employee);
            $this->fail('再設定メールの取り消しが成功扱いになりました。');
        } catch (RuntimeException $exception) {
            $this->assertSame('メール送信が取り消されました。', $exception->getMessage());
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $employee->email]);
    }

    public function test_failed_delivery_does_not_discard_a_later_token(): void
    {
        config(['mail.default' => 'array']);
        $employee = User::factory()->create();
        $laterToken = null;
        Event::listen(MessageSending::class, function () use ($employee, &$laterToken): bool {
            $laterToken = Password::broker()->createToken($employee);

            return false;
        });

        try {
            app(PasswordResetService::class)->sendLink($employee);
            $this->fail('再設定メールの取り消しが成功扱いになりました。');
        } catch (RuntimeException $exception) {
            $this->assertSame('メール送信が取り消されました。', $exception->getMessage());
        }

        $this->assertNotNull($laterToken);
        $this->assertTrue(Password::broker()->tokenExists($employee, $laterToken));
    }

    private function issueLink(User $employee): string
    {
        config(['mail.default' => 'array', 'app.url' => 'https://megurume.example']);

        $this->assertSame(Password::RESET_LINK_SENT, app(PasswordResetService::class)->sendLink($employee));
        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame($employee->email, $email->getTo()[0]->getAddress());
        $link = trim(last(explode("\n", $email->getTextBody())));
        $this->assertStringStartsWith('https://megurume.example/reset-password/', $link);
        $this->assertStringContainsString('href="'.$link.'"', $email->getHtmlBody());
        $this->assertStringContainsString('パスワードを再設定する', $email->getHtmlBody());
        $this->assertStringContainsString('このメールに心当たりがない場合', $email->getHtmlBody());

        return $link;
    }
}
