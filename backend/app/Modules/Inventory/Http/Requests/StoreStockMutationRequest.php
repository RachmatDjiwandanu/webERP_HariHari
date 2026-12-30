<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Shared\Enums\MutationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMutationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['no_referensi', 'keterangan'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed[$field] = trim((string) $this->input($field));
            }
        }

        if ($trimmed !== []) {
            $this->merge($trimmed);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'id_item' => ['required', 'integer', Rule::exists('items', 'id_item')],
            'jenis_mutasi' => ['required', 'string', Rule::enum(MutationType::class)],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'no_referensi' => ['required', 'string', 'max:30'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_item.required' => 'Barang wajib dipilih.',
            'id_item.integer' => 'Barang yang dipilih tidak valid.',
            'id_item.exists' => 'Barang yang dipilih tidak ditemukan.',
            'jenis_mutasi.required' => 'Jenis mutasi wajib diisi.',
            'jenis_mutasi.string' => 'Jenis mutasi tidak valid.',
            'jenis_mutasi.enum' => 'Jenis mutasi harus masuk atau keluar.',
            'qty.required' => 'Jumlah wajib diisi.',
            'qty.integer' => 'Jumlah harus berupa bilangan bulat.',
            'qty.min' => 'Jumlah minimal 1.',
            'qty.max' => 'Jumlah terlalu besar.',
            'no_referensi.required' => 'Nomor referensi wajib diisi.',
            'no_referensi.string' => 'Nomor referensi harus berupa teks.',
            'no_referensi.max' => 'Nomor referensi maksimal 30 karakter.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ];
    }
}
