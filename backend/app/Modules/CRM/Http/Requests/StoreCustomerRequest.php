<?php

namespace App\Modules\CRM\Http\Requests;

use App\Modules\CRM\Enums\CustomerType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('kode_customer')) {
            $this->merge([
                'kode_customer' => strtoupper(trim((string) $this->input('kode_customer'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode_customer' => ['nullable', 'string', 'max:20', Rule::unique('customers', 'kode_customer')],
            'nama_customer' => ['required', 'string', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['nullable', 'string'],
            'tipe_pelanggan' => ['sometimes', 'string', Rule::in(CustomerType::values())],
            'poin_member' => ['nullable', 'integer', 'min:0'],
            'tanggal_daftar' => ['nullable', 'date'],
        ];
    }
}
