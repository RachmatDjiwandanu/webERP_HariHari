<?php

namespace App\Modules\Inventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];

        foreach (['kode_barcode', 'nama_item', 'satuan'] as $field) {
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
            'kode_barcode' => ['required', 'string', 'max:50', Rule::unique('items', 'kode_barcode')],
            'nama_item' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'integer', Rule::exists('categories', 'id_kategori')],
            'id_supplier' => ['required', 'integer', Rule::exists('suppliers', 'id_supplier')],
            'satuan' => ['required', 'string', 'max:20'],
            'harga_beli' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'stok_awal' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'stok_minimum' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_barcode.required' => 'Kode barcode wajib diisi.',
            'kode_barcode.string' => 'Kode barcode harus berupa teks.',
            'kode_barcode.max' => 'Kode barcode maksimal 50 karakter.',
            'kode_barcode.unique' => 'Kode barcode sudah digunakan.',
            'nama_item.required' => 'Nama barang wajib diisi.',
            'nama_item.string' => 'Nama barang harus berupa teks.',
            'nama_item.max' => 'Nama barang maksimal 150 karakter.',
            'id_kategori.required' => 'Kategori wajib dipilih.',
            'id_kategori.integer' => 'Kategori yang dipilih tidak valid.',
            'id_kategori.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'id_supplier.required' => 'Supplier wajib dipilih.',
            'id_supplier.integer' => 'Supplier yang dipilih tidak valid.',
            'id_supplier.exists' => 'Supplier yang dipilih tidak ditemukan.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.string' => 'Satuan harus berupa teks.',
            'satuan.max' => 'Satuan maksimal 20 karakter.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_beli.numeric' => 'Harga beli harus berupa angka.',
            'harga_beli.min' => 'Harga beli tidak boleh negatif.',
            'harga_beli.max' => 'Harga beli terlalu besar.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka.',
            'harga_jual.min' => 'Harga jual tidak boleh negatif.',
            'harga_jual.max' => 'Harga jual terlalu besar.',
            'stok_awal.integer' => 'Stok awal harus berupa bilangan bulat.',
            'stok_awal.min' => 'Stok awal tidak boleh negatif.',
            'stok_awal.max' => 'Stok awal terlalu besar.',
            'stok_minimum.integer' => 'Stok minimum harus berupa bilangan bulat.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
            'stok_minimum.max' => 'Stok minimum terlalu besar.',
        ];
    }
}
