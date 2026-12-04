<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use SensitiveParameter;

class PasswordResetService
{
    public function __construct(private readonly MailSender $mailSender) {}

    /**
     * 管理者側で操作権限を確認した後、対象社員を渡す。
     * 送信成功・送信間隔・対象外はLaravelのPassword定数で返す。
     */
    public function sendLink(User $employee): string
    {
        return DB::transaction(function () use ($employee): string {
            $user = User::query()->whereKey($employee->getKey())->where('role', 'employee')->lockForUpdate()->first();

            if ($user === null || blank($user->email)) {
                return Password::INVALID_USER;
            }

            $broker = Password::broker();

            return $broker->sendResetLink(
                ['id' => $user->getKey(), 'email' => $user->email, 'role' => 'employee'],
                function (User $user, #[SensitiveParameter] string $token): void {
                    $mailer = config('mail.default');
                    if (in_array(config("mail.mailers.{$mailer}.transport"), ['log', 'failover'], true)) {
                        throw new RuntimeException('再設定メールには、本文をログに保存しないメール設定が必要です。');
                    }

                    // メールアドレスの再割り当て後もトークンを元の社員に限定する。
                    $linkToken = strtr(Crypt::encryptString($user->getKey().'|'.$token), '+/', '-_');
                    $url = rtrim(config('app.url'), '/').route('password.reset', ['token' => $linkToken], false);
                    $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

                    $this->mailSender->sendBranded(
                        $user->email,
                        'メグルメのパスワード再設定',
                        "以下のリンクから、新しいパスワードを設定してください。\nリンクの有効期限は発行から{$minutes}分です。",
                        actionUrl: $url,
                        view: 'emails.password-reset',
                    );
                },
            );
        });
    }

    public function isValid(#[SensitiveParameter] string $linkToken): bool
    {
        $credentials = $this->decodeLink($linkToken);

        if ($credentials === null) {
            return false;
        }

        [$userId, $token] = $credentials;
        $user = User::query()->where('role', 'employee')->find($userId);

        return $user !== null && filled($user->email) && Password::broker()->tokenExists($user, $token);
    }

    public function reset(#[SensitiveParameter] string $linkToken, #[SensitiveParameter] string $password): bool
    {
        $credentials = $this->decodeLink($linkToken);

        if ($credentials === null) {
            return false;
        }

        [$userId, $token] = $credentials;

        return DB::transaction(function () use ($userId, $token, $password): bool {
            $user = User::query()->whereKey($userId)->where('role', 'employee')->lockForUpdate()->first();

            if ($user === null || blank($user->email)) {
                return false;
            }

            $status = Password::broker()->reset([
                'id' => $user->getKey(),
                'email' => $user->email,
                'role' => 'employee',
                'token' => $token,
                'password' => $password,
            ], function (User $user, #[SensitiveParameter] string $password): void {
                $user->password = Hash::make($password);
                $user->failed_login_attempts = 0;
                $user->save();
            });

            return $status === Password::PASSWORD_RESET;
        });
    }

    /** @return array{string, string}|null */
    private function decodeLink(#[SensitiveParameter] string $linkToken): ?array
    {
        if (strlen($linkToken) > 1024) {
            return null;
        }

        try {
            $parts = explode('|', Crypt::decryptString(strtr($linkToken, '-_', '+/')), 2);

            return count($parts) === 2 ? $parts : null;
        } catch (DecryptException) {
            return null;
        }
    }
}
