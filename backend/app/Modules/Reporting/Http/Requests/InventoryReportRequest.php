<?php

namespace App\Modules\Reporting\Http\Requests;

use Illuminate\Validation\Rule;

class InventoryReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'id_kategori' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id_kategori')],
            'status_stok' => ['sometimes', 'nullable', 'string', Rule::in(['aman', 'menipis', 'kritis', 'habis'])],
            'sort_by' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['nama_item', 'kode_barcode', 'stok_sekarang', 'stok_minimum', 'nilai_persediaan']),
            ],
        ]);
    }
}
