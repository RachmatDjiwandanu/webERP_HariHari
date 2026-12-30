<?php

namespace Database\Seeders;

use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\ActiveStatus;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'kode_supplier' => 'SUP-001',
                'nama_supplier' => 'PT Sumber Makmur Sejahtera',
                'kontak_person' => 'Hendra Wijaya',
                'no_telepon' => '0215550101',
                'email' => 'purchasing@sumbermakmur.test',
                'alamat' => 'Jl. Merdeka No. 10, Jakarta',
                'status' => ActiveStatus::Aktif,
            ],
            [
                'kode_supplier' => 'SUP-002',
                'nama_supplier' => 'CV Pangan Nusantara',
                'kontak_person' => 'Sari Lestari',
                'no_telepon' => '0225550202',
                'email' => 'sales@pangan-nusantara.test',
                'alamat' => 'Jl. Asia Afrika No. 25, Bandung',
                'status' => ActiveStatus::Aktif,
            ],
            [
                'kode_supplier' => 'SUP-003',
                'nama_supplier' => 'PT Kebutuhan Rumah Tangga',
                'kontak_person' => 'Budi Santoso',
                'no_telepon' => '0315550303',
                'email' => 'order@kebutuhanrumah.test',
                'alamat' => 'Jl. Pemuda No. 8, Surabaya',
                'status' => ActiveStatus::Aktif,
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::query()->firstOrCreate(
                ['kode_supplier' => $supplier['kode_supplier']],
                $supplier,
            );
        }
    }
}
