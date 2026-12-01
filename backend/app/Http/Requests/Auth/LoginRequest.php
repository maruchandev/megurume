<?php

namespace App\Http\Requests\Auth;

use App\Rules\BcryptPassword;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'string', 'max:30'],
            'password' => [
                'bail',
                'required',
                'string',
                new BcryptPassword('社員IDかパスワードが違います'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => '社員IDを入力してください。',
            'employee_id.max' => '社員IDは30文字以内で入力してください。',
            'password.required' => 'パスワードを入力してください。',
        ];
    }
}
