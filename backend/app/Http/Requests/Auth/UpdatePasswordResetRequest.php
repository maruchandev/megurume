<?php

namespace App\Http\Requests\Auth;

use App\Rules\BcryptPassword;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordResetRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:1024'],
            'password' => ['bail', 'required', 'string', new BcryptPassword, 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'token' => '再設定リンク',
            'password' => '新しいパスワード',
            'password_confirmation' => '確認用パスワード',
        ];
    }

    public function messages(): array
    {
        return [
            'token.*' => '再設定リンクが無効です。管理者に再送をご依頼ください。',
            'required' => ':attributeを入力してください。',
            'string' => ':attributeは文字列で入力してください。',
            'password.confirmed' => 'パスワードと確認用パスワードが一致しません。',
        ];
    }

    protected function getRedirectUrl(): string
    {
        $token = $this->input('token');

        if (! is_string($token) || ! preg_match('/\A[A-Za-z0-9_=-]{1,1024}\z/', $token)) {
            return route('login');
        }

        // 再設定画面はRefererを送信しないため、入力エラー時の戻り先を指定する。
        return route('password.reset', ['token' => $token]);
    }
}
