<?php

namespace App\Modules\Reporting\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class OverviewReportRequest extends ReportRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return array_merge($this->commonRules(), [
            'group_by' => ['sometimes', 'nullable', 'string', Rule::in(['day', 'week', 'month'])],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $start = $this->input('start_date');
            $end = $this->input('end_date');

            if (! is_string($start) || ! is_string($end)) {
                return;
            }

            $span = CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end));

            if ($span > 731) {
                $validator->errors()->add('end_date', 'Rentang tanggal laporan maksimal 2 tahun.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'group_by.in' => 'Pengelompokan grafik harus day, week, atau month.',
        ]);
    }
}
