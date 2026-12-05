<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rejection_comment' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_comment.required' => '却下する理由を入力してください。',
            'rejection_comment.string' => '却下する理由は文字で入力してください。',
            'rejection_comment.max' => '却下する理由は500文字以内で入力してください。',
        ];
    }
}
