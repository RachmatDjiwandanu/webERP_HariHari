<?php

namespace App\Modules\CRM\Support;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Models\Customer;

class CustomerCodeGenerator
{
    public function generate(string $tipePelanggan): string
    {
        $prefix = $tipePelanggan === CustomerType::Member->value ? 'MBR-' : 'CUST-';

        $existingCodes = Customer::query()
            ->where('kode_customer', 'like', $prefix.'%')
            ->pluck('kode_customer');

        $maxNumber = 0;

        foreach ($existingCodes as $code) {
            $suffix = substr((string) $code, strlen($prefix));

            if (ctype_digit($suffix)) {
                $maxNumber = max($maxNumber, (int) $suffix);
            }
        }

        return $prefix.str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}
