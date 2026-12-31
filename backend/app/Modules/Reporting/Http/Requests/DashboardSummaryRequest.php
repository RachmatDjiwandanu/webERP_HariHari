<?php

namespace App\Modules\Reporting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'end_date' => array_values(array_filter([
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                $this->filled('start_date') ? 'after_or_equal:start_date' : null,
            ])),
            'trend_period' => ['sometimes', 'nullable', 'string', Rule::in(['7d', '30d', '12m'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'end_date.date_format' => 'Format tanggal sampai harus YYYY-MM-DD.',
            'end_date.after_or_equal' => 'Tanggal sampai harus sama dengan atau setelah tanggal mulai.',
            'trend_period.in' => 'Periode tren harus 7d, 30d, atau 12m.',
        ];
    }
}
