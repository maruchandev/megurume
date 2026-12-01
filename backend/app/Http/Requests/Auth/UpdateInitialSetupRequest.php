<?php

namespace App\Http\Requests\Auth;

use App\Rules\BcryptPassword;
use Illuminate\Foundation\Http\FormRequest;

class UpdateInitialSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if ($user->role !== 'employee') {
            return false;
        }

        return $user->is_initial_setup_completed === false;
    }

    public function rules(): array
    {
        return [
            'full_name_kana' => ['required', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:20'],
            'username' => ['required', 'string', 'max:50'],
            'password' => ['bail', 'required', 'string', new BcryptPassword, 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name_kana' => 'フリガナ',
            'phone_number' => '電話番号',
            'username' => 'ユーザー名',
            'password' => 'パスワード',
            'password_confirmation' => '確認用パスワード',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください。',
            'string' => ':attributeは文字列で入力してください。',
            'max.string' => ':attributeは:max文字以内で入力してください。',
            'password.confirmed' => 'パスワードと確認用パスワードが一致しません。',
        ];
    }
}
