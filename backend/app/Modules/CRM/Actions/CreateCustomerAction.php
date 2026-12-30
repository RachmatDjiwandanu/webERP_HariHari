<?php

namespace App\Modules\CRM\Actions;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Support\CustomerCodeGenerator;
use Illuminate\Support\Facades\DB;

class CreateCustomerAction
{
    public function __construct(
        private readonly CustomerCodeGenerator $codeGenerator,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Customer
    {
        return DB::transaction(function () use ($data): Customer {
            $tipe = $data['tipe_pelanggan'] ?? CustomerType::Umum->value;
            $isMember = $tipe === CustomerType::Member->value;

            $kode = isset($data['kode_customer']) && trim((string) $data['kode_customer']) !== ''
                ? strtoupper(trim((string) $data['kode_customer']))
                : $this->codeGenerator->generate($tipe);

            $tanggalDaftar = $data['tanggal_daftar'] ?? ($isMember ? now()->toDateString() : null);
            $poinMember = $isMember ? (int) ($data['poin_member'] ?? 0) : 0;

            return Customer::query()->create([
                'kode_customer' => $kode,
                'nama_customer' => trim((string) $data['nama_customer']),
                'no_telepon' => $data['no_telepon'] ?? null,
                'email' => $data['email'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'tipe_pelanggan' => $tipe,
                'poin_member' => $poinMember,
                'tanggal_daftar' => $tanggalDaftar,
            ]);
        });
    }
}
