<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BcryptPassword implements ValidationRule
{
    public function __construct(private readonly ?string $message = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (str_contains($value, "\0")) {
            $fail($this->message ?? 'パスワードに使用できない文字が含まれています。');

            return;
        }

        // bcryptは先頭72バイトまでしか照合しないため、文字数ではなくバイト数で確認する。
        if (strlen($value) > 72) {
            $fail($this->message ?? 'パスワードは72バイト以内で入力してください。');
        }
    }
}
