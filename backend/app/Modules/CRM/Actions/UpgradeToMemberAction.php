<?php

namespace App\Modules\CRM\Actions;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpgradeToMemberAction
{
    public function execute(Customer $customer, ?string $tanggalDaftar = null): Customer
    {
        if ($customer->isMember()) {
            throw ValidationException::withMessages([
                'tipe_pelanggan' => ['Pelanggan sudah berstatus member.'],
            ]);
        }

        return DB::transaction(function () use ($customer, $tanggalDaftar): Customer {
            /** @var Customer $locked */
            $locked = Customer::query()
                ->whereKey($customer->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->tipe_pelanggan = CustomerType::Member->value;
            $locked->tanggal_daftar = $tanggalDaftar
                ?? $locked->tanggal_daftar?->toDateString()
                ?? now()->toDateString();
            $locked->save();

            return $locked->refresh();
        });
    }
}
