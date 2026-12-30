<?php

namespace Database\Seeders;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use Illuminate\Database\Seeder;

class CrmSeeder extends Seeder
{
    /**
     * Seed sample CRM customers and promotions.
     */
    public function run(): void
    {
        $customers = [
            [
                'kode_customer' => 'CUST-0001',
                'nama_customer' => 'Pelanggan Umum',
                'no_telepon' => null,
                'email' => null,
                'alamat' => null,
                'tipe_pelanggan' => CustomerType::Umum->value,
                'poin_member' => 0,
                'tanggal_daftar' => null,
            ],
            [
                'kode_customer' => 'MBR-0001',
                'nama_customer' => 'Budi Santoso',
                'no_telepon' => '081234567890',
                'email' => 'budi.santoso@example.com',
                'alamat' => 'Jl. Ahmad Yani No. 12, Bekasi',
                'tipe_pelanggan' => CustomerType::Member->value,
                'poin_member' => 120,
                'tanggal_daftar' => now()->subMonths(3)->toDateString(),
            ],
            [
                'kode_customer' => 'MBR-0002',
                'nama_customer' => 'Siti Aminah',
                'no_telepon' => '081298765432',
                'email' => 'siti.aminah@example.com',
                'alamat' => 'Jl. Kalimalang No. 45, Bekasi',
                'tipe_pelanggan' => CustomerType::Member->value,
                'poin_member' => 55,
                'tanggal_daftar' => now()->subMonth()->toDateString(),
            ],
        ];

        foreach ($customers as $customer) {
            Customer::query()->updateOrCreate(
                ['kode_customer' => $customer['kode_customer']],
                $customer,
            );
        }

        $promotions = [
            [
                'kode_promo' => 'MEMBER10',
                'nama_promo' => 'Diskon Member 10%',
                'tipe_diskon' => DiscountType::Persen->value,
                'nilai_diskon' => 10.00,
                'min_belanja' => 50000.00,
                'target_pelanggan' => PromotionTarget::Member->value,
                'tanggal_mulai' => now()->subDays(7)->toDateString(),
                'tanggal_selesai' => now()->addDays(30)->toDateString(),
                'status' => PromotionStatus::Aktif->value,
            ],
            [
                'kode_promo' => 'HEMAT15K',
                'nama_promo' => 'Potongan Belanja Rp 15.000',
                'tipe_diskon' => DiscountType::Nominal->value,
                'nilai_diskon' => 15000.00,
                'min_belanja' => 100000.00,
                'target_pelanggan' => PromotionTarget::Semua->value,
                'tanggal_mulai' => now()->subDays(3)->toDateString(),
                'tanggal_selesai' => now()->addDays(14)->toDateString(),
                'status' => PromotionStatus::Aktif->value,
            ],
            [
                'kode_promo' => 'AKHIRTAHUN',
                'nama_promo' => 'Promo Akhir Tahun (Nonaktif)',
                'tipe_diskon' => DiscountType::Persen->value,
                'nilai_diskon' => 15.00,
                'min_belanja' => 150000.00,
                'target_pelanggan' => PromotionTarget::Semua->value,
                'tanggal_mulai' => now()->subMonths(2)->toDateString(),
                'tanggal_selesai' => now()->subMonth()->toDateString(),
                'status' => PromotionStatus::Nonaktif->value,
            ],
        ];

        foreach ($promotions as $promotion) {
            Promotion::query()->updateOrCreate(
                ['kode_promo' => $promotion['kode_promo']],
                $promotion,
            );
        }
    }
}
