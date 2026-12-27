<?php

namespace App\Modules\SCM\Http\Requests;

use App\Shared\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplierStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in(array_map(static fn (ActiveStatus $status): string => $status->value, ActiveStatus::cases())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status supplier wajib diisi.',
            'status.string' => 'Status supplier harus berupa teks.',
            'status.in' => 'Status supplier harus aktif atau nonaktif.',
        ];
    }
}
