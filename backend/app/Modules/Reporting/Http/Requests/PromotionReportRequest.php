<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Shared\Enums\ActiveStatus;
use Illuminate\Validation\Rule;

class PromotionReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (ActiveStatus $status): string => $status->value, ActiveStatus::cases())),
            ],
            'sort_by' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in([
                    'nama_promo',
                    'kode_promo',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'jumlah_transaksi',
                    'total_diskon',
                    'total_penjualan',
                ]),
            ],
        ]);
    }
}
