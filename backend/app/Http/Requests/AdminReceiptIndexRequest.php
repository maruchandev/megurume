<?php

namespace App\Http\Requests;

use App\Models\Receipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminReceiptIndexRequest extends FormRequest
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
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => array_filter([
                'nullable',
                'date_format:Y-m-d',
                // 開始日があるときだけ、終了日との前後を確認する
                $this->filled('date_from') ? 'after_or_equal:date_from' : null,
            ]),
            'status' => ['nullable', Rule::in([
                Receipt::STATUS_PENDING,
                Receipt::STATUS_APPROVED,
                Receipt::STATUS_REJECTED,
            ])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_from.date_format' => '開始日は日付で指定してください。',
            'date_to.date_format' => '終了日は日付で指定してください。',
            'date_to.after_or_equal' => '終了日は開始日以降の日付を指定してください。',
            'status.in' => '承認状態は一覧の選択肢から選んでください。',
        ];
    }
}
