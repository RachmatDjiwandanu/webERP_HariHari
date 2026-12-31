<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Shared\Enums\PaymentMethod;
use App\Shared\Enums\SaleStatus;
use Illuminate\Validation\Rule;

class SalesReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'metode_pembayaran' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (PaymentMethod $method): string => $method->value, PaymentMethod::cases())),
            ],
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (SaleStatus $status): string => $status->value, SaleStatus::cases())),
            ],
            'id_user' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id_user')],
            'sort_by' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['tanggal_transaksi', 'no_transaksi', 'total_belanja', 'diskon', 'total_bayar']),
            ],
        ]);
    }
}
