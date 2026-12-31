<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Shared\Enums\MutationType;
use Illuminate\Validation\Rule;

class StockMutationReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'jenis_mutasi' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (MutationType $type): string => $type->value, MutationType::cases())),
            ],
            'id_item' => ['sometimes', 'nullable', 'integer', Rule::exists('items', 'id_item')],
            'sort_by' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['tanggal_mutasi', 'no_referensi', 'qty', 'stok_akhir']),
            ],
        ]);
    }
}
