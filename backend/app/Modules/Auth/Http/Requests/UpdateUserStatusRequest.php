<?php

namespace App\Modules\Auth\Http\Requests;

use App\Shared\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserStatusRequest extends FormRequest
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
            'status.required' => 'Status akun wajib diisi.',
            'status.string' => 'Status akun harus berupa teks.',
            'status.in' => 'Status akun harus aktif atau nonaktif.',
        ];
    }
}
