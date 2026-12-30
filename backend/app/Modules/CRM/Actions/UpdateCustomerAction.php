<?php

namespace App\Modules\CRM\Actions;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Models\Customer;
use Illuminate\Support\Facades\DB;

class UpdateCustomerAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data): Customer {
            $wasMember = $customer->isMember();
            $newTipe = $data['tipe_pelanggan'] ?? $customer->tipe_pelanggan;

            $payload = [];

            foreach (['nama_customer', 'no_telepon', 'email', 'alamat', 'tipe_pelanggan', 'tanggal_daftar'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $field === 'nama_customer'
                        ? trim((string) $data[$field])
                        : $data[$field];
                }
            }

            if (array_key_exists('kode_customer', $data) && trim((string) $data['kode_customer']) !== '') {
                $payload['kode_customer'] = strtoupper(trim((string) $data['kode_customer']));
            }

            if (! $wasMember && $newTipe === CustomerType::Member->value) {
                $hasTanggalDaftar = array_key_exists('tanggal_daftar', $payload)
                    ? ! empty($payload['tanggal_daftar'])
                    : $customer->tanggal_daftar !== null;

                if (! $hasTanggalDaftar) {
                    $payload['tanggal_daftar'] = now()->toDateString();
                }
            }

            $customer->fill($payload);
            $customer->save();

            return $customer->refresh();
        });
    }
}
