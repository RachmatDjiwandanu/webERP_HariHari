<?php

namespace Tests\Feature\CRM;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\CRM\Concerns\SetsUpCrmTestSchema;
use Tests\TestCase;

class PromotionApiTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpCrmTestSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCrmSupportingSchema();
    }

    public function test_admin_can_crud_promotions_with_validation_guards(): void
    {
        $this->actingAsRole(1);

        // Percentage > 100 rejected
        $this->postJson('/api/v1/crm/promotions', [
            'kode_promo' => 'OVER100',
            'nama_promo' => 'Promo Tidak Valid',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 150,
            'target_pelanggan' => 'semua',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ])->assertUnprocessable()->assertJsonValidationErrors(['nilai_diskon']);

        // End date before start date rejected
        $this->postJson('/api/v1/crm/promotions', [
            'kode_promo' => 'BADDATE',
            'nama_promo' => 'Tanggal Terbalik',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 10000,
            'target_pelanggan' => 'semua',
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-10',
        ])->assertUnprocessable()->assertJsonValidationErrors(['tanggal_selesai']);

        // Valid create (auto-uppercase kode_promo)
        $createRes = $this->postJson('/api/v1/crm/promotions', [
            'kode_promo' => 'hemat20k',
            'nama_promo' => 'Hemat Rp 20.000',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 20000,
            'min_belanja' => 100000,
            'target_pelanggan' => 'semua',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(10)->toDateString(),
            'status' => 'aktif',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.kode_promo', 'HEMAT20K')
            ->assertJsonPath('data.is_currently_active', true);

        $promoId = $createRes->json('data.id_promotion');

        // Partial update switching to persen while existing nilai_diskon = 20000 must fail
        $this->putJson("/api/v1/crm/promotions/{$promoId}", [
            'tipe_diskon' => 'persen',
        ])->assertUnprocessable()->assertJsonValidationErrors(['nilai_diskon']);

        // Valid update
        $this->putJson("/api/v1/crm/promotions/{$promoId}", [
            'nama_promo' => 'Hemat 20K Spesial',
            'nilai_diskon' => 25000,
        ])->assertOk()
            ->assertJsonPath('data.nama_promo', 'Hemat 20K Spesial')
            ->assertJsonPath('data.nilai_diskon', 25000);

        // Toggle status
        $this->patchJson("/api/v1/crm/promotions/{$promoId}/status", [
            'status' => 'nonaktif',
        ])->assertOk()
            ->assertJsonPath('data.status', 'nonaktif')
            ->assertJsonPath('data.is_currently_active', false);

        // Usage count on show endpoint
        DB::table('sales')->insert([
            [
                'no_transaksi' => 'TRX-202612-0010',
                'tanggal_transaksi' => '2026-12-28 09:00:00',
                'total_belanja' => 120000,
                'id_promotion' => $promoId,
                'diskon' => 25000,
                'total_bayar' => 95000,
                'metode_pembayaran' => 'tunai',
                'status' => 'lunas',
            ],
            [
                'no_transaksi' => 'TRX-202612-0011',
                'tanggal_transaksi' => '2026-12-28 09:10:00',
                'total_belanja' => 120000,
                'id_promotion' => $promoId,
                'diskon' => 25000,
                'total_bayar' => 95000,
                'metode_pembayaran' => 'tunai',
                'status' => 'batal',
            ],
        ]);

        $this->getJson("/api/v1/crm/promotions/{$promoId}")
            ->assertOk()
            ->assertJsonPath('data.usage_count', 1);

        // Delete promotion
        $this->deleteJson("/api/v1/crm/promotions/{$promoId}")->assertOk();
        $this->assertDatabaseMissing('promotions', ['id_promotion' => $promoId]);
    }

    public function test_calculate_and_eligible_promotion_endpoints(): void
    {
        $this->actingAsRole(2); // Kasir

        $member = Customer::query()->create([
            'kode_customer' => 'MBR-0001',
            'nama_customer' => 'Tono Member',
            'tipe_pelanggan' => CustomerType::Member->value,
        ]);

        $umum = Customer::query()->create([
            'kode_customer' => 'CUST-0001',
            'nama_customer' => 'Tini Umum',
            'tipe_pelanggan' => CustomerType::Umum->value,
        ]);

        Promotion::query()->create([
            'kode_promo' => 'MEMBER15',
            'nama_promo' => 'Diskon Member 15%',
            'tipe_diskon' => DiscountType::Persen->value,
            'nilai_diskon' => 15,
            'min_belanja' => 50000,
            'target_pelanggan' => PromotionTarget::Member->value,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(7)->toDateString(),
            'status' => PromotionStatus::Aktif->value,
        ]);

        Promotion::query()->create([
            'kode_promo' => 'UMUM10K',
            'nama_promo' => 'Potongan 10K Semua',
            'tipe_diskon' => DiscountType::Nominal->value,
            'nilai_diskon' => 10000,
            'min_belanja' => 50000,
            'target_pelanggan' => PromotionTarget::Semua->value,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(7)->toDateString(),
            'status' => PromotionStatus::Aktif->value,
        ]);

        // Calculate member promo for member -> eligible (15% of 100k = 15k)
        $this->postJson('/api/v1/crm/promotions/calculate', [
            'kode_promo' => 'MEMBER15',
            'total_belanja' => 100000,
            'id_customer' => $member->id_customer,
        ])->assertOk()
            ->assertJsonPath('data.eligible', true)
            ->assertJsonPath('data.diskon', 15000)
            ->assertJsonPath('data.total_setelah_diskon', 85000);

        // Calculate member promo for umum -> ineligible
        $this->postJson('/api/v1/crm/promotions/calculate', [
            'kode_promo' => 'MEMBER15',
            'total_belanja' => 100000,
            'id_customer' => $umum->id_customer,
        ])->assertOk()
            ->assertJsonPath('data.eligible', false)
            ->assertJsonPath('data.diskon', 0);

        // Eligible list for member returns 2 sorted by highest discount (MEMBER15 first)
        $this->getJson("/api/v1/crm/promotions/eligible?total_belanja=100000&id_customer={$member->id_customer}")
            ->assertOk()
            ->assertJsonPath('meta.total_eligible', 2)
            ->assertJsonPath('data.0.promotion.kode_promo', 'MEMBER15')
            ->assertJsonPath('data.1.promotion.kode_promo', 'UMUM10K');

        // Eligible list for umum returns only UMUM10K
        $this->getJson("/api/v1/crm/promotions/eligible?total_belanja=100000&id_customer={$umum->id_customer}")
            ->assertOk()
            ->assertJsonPath('meta.total_eligible', 1)
            ->assertJsonPath('data.0.promotion.kode_promo', 'UMUM10K');
    }
}
