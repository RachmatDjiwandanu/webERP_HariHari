<?php

namespace App\Modules\Reporting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['search', 'sort_by'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed[$field] = trim((string) $this->input($field));
            }
        }

        if (is_string($this->input('sort_dir'))) {
            $trimmed['sort_dir'] = strtolower(trim((string) $this->input('sort_dir')));
        }

        if ($trimmed !== []) {
            $this->merge($trimmed);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'end_date' => array_values(array_filter([
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                $this->filled('start_date') ? 'after_or_equal:start_date' : null,
            ])),
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort_dir' => ['sometimes', 'nullable', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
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
            'search.max' => 'Kata kunci pencarian maksimal 100 karakter.',
            'sort_dir.in' => 'Arah pengurutan harus asc atau desc.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa angka.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
            'page.integer' => 'Nomor halaman harus berupa angka.',
            'page.min' => 'Nomor halaman minimal 1.',
        ];
    }
}
