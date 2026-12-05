<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\BcryptPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public const DUPLICATE_EMAIL_MESSAGE = 'このメールアドレスは既に使用されています。';

    protected $redirectRoute = 'profile.show';

    protected $errorBag = 'profile';

    public function rules(): array
    {
        return [
            'username' => ['nullable', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:100'],
            'full_name_kana' => ['nullable', 'string', 'max:100'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'email' => ['bail', 'required', 'email', 'max:254', Rule::unique(User::class)->ignore($this->user())],
            'current_password' => ['bail', 'nullable', 'required_with:password,password_confirmation', 'string', new BcryptPassword],
            'password' => ['bail', 'nullable', 'required_with:current_password,password_confirmation', 'string', new BcryptPassword, 'confirmed'],
            'password_confirmation' => ['nullable', 'required_with:current_password,password', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'ユーザー名',
            'full_name' => '氏名',
            'full_name_kana' => 'フリガナ',
            'phone_number' => '電話番号',
            'email' => 'メールアドレス',
            'current_password' => '現在のパスワード',
            'password' => '新しいパスワード',
            'password_confirmation' => '確認用パスワード',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください。',
            'required_with' => ':attributeを入力してください。',
            'string' => ':attributeは文字列で入力してください。',
            'max.string' => ':attributeは:max文字以内で入力してください。',
            'email.email' => 'メールアドレスの形式で入力してください。',
            'email.unique' => self::DUPLICATE_EMAIL_MESSAGE,
            'password.confirmed' => '新しいパスワードと確認用パスワードが一致しません。',
        ];
    }
}
