<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Shared\Enums\CustomerType;
use App\Shared\Enums\SaleStatus;
use Illuminate\Validation\Rule;

class CustomerReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'tipe_pelanggan' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (CustomerType $type): string => $type->value, CustomerType::cases())),
            ],
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (SaleStatus $status): string => $status->value, SaleStatus::cases())),
            ],
            'id_customer' => ['sometimes', 'nullable', 'integer', Rule::exists('customers', 'id_customer')],
            'sort_by' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['tanggal_transaksi', 'no_transaksi', 'total_bayar', 'total_belanja']),
            ],
        ]);
    }
}
