<?php

namespace App\Modules\CRM\Http\Requests;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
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
        /** @var Customer|int|string|null $customer */
        $customer = $this->route('customer');
        $customerId = $customer instanceof Customer ? $customer->id_customer : $customer;

        return [
            'kode_customer' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('customers', 'kode_customer')->ignore($customerId, 'id_customer'),
            ],
            'nama_customer' => ['sometimes', 'required', 'string', 'max:100'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['nullable', 'string'],
            'tipe_pelanggan' => ['sometimes', 'required', 'string', Rule::in(CustomerType::values())],
            'tanggal_daftar' => ['nullable', 'date'],
        ];
    }
}
