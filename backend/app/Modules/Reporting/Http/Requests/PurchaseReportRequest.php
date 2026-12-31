<?php

namespace App\Modules\Reporting\Http\Requests;

use App\Shared\Enums\OrderStatus;
use Illuminate\Validation\Rule;

class PurchaseReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'id_supplier' => ['sometimes', 'nullable', 'integer', Rule::exists('suppliers', 'id_supplier')],
            'status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(array_map(static fn (OrderStatus $status): string => $status->value, OrderStatus::cases())),
            ],
            'sort_by' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(['tanggal_order', 'no_order', 'total_order', 'status']),
            ],
        ]);
    }
}
