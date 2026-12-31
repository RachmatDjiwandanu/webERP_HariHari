<?php

namespace App\Modules\Reporting\Http\Requests;

use Illuminate\Validation\Rule;

class BestSellerReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'id_kategori' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id_kategori')],
            'sort_by' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['qty_terjual', 'total_omzet', 'nama_item', 'kode_barcode']),
            ],
        ]);
    }
}
