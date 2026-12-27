<?php

namespace App\Modules\SCM\Http\Requests;

use App\Shared\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierRequest extends FormRequest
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
            'kode_supplier' => ['nullable', 'string', 'max:20', Rule::unique('suppliers', 'kode_supplier')],
            'nama_supplier' => ['required', 'string', 'max:100'],
            'kontak_person' => ['nullable', 'string', 'max:100'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['nullable', 'string'],
            'status' => [
                'nullable',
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
            'kode_supplier.max' => 'Kode supplier maksimal 20 karakter.',
            'kode_supplier.unique' => 'Kode supplier sudah digunakan.',
            'nama_supplier.required' => 'Nama supplier wajib diisi.',
            'nama_supplier.max' => 'Nama supplier maksimal 100 karakter.',
            'kontak_person.max' => 'Nama kontak person maksimal 100 karakter.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'status.in' => 'Status supplier harus aktif atau nonaktif.',
        ];
    }
}
