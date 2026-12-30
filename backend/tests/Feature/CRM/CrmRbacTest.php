<?php

namespace Tests\Feature\CRM;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\CRM\Concerns\SetsUpCrmTestSchema;
use Tests\TestCase;

class CrmRbacTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpCrmTestSchema;

    private Customer $customer;

    private Promotion $promotion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCrmSupportingSchema();

        $this->customer = Customer::query()->create([
            'kode_customer' => 'CUST-0001',
            'nama_customer' => 'Pelanggan Test',
            'tipe_pelanggan' => CustomerType::Umum->value,
        ]);

        $this->promotion = Promotion::query()->create([
            'kode_promo' => 'PROMO1',
            'nama_promo' => 'Promo Test',
            'tipe_diskon' => DiscountType::Nominal->value,
            'nilai_diskon' => 5000,
            'min_belanja' => 20000,
            'target_pelanggan' => PromotionTarget::Semua->value,
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(5)->toDateString(),
            'status' => PromotionStatus::Aktif->value,
        ]);
    }

    public function test_unauthenticated_requests_receive_401(): void
    {
        $this->getJson('/api/v1/crm/customers')->assertUnauthorized();
        $this->getJson('/api/v1/crm/promotions')->assertUnauthorized();
        $this->postJson('/api/v1/crm/customers', [])->assertUnauthorized();
    }

    public function test_inactive_user_receives_403(): void
    {
        $this->actingAsRole(1, 'nonaktif');

        $this->getJson('/api/v1/crm/customers')->assertForbidden();
        $this->getJson('/api/v1/crm/promotions')->assertForbidden();
    }

    public function test_staff_gudang_and_staff_pembelian_cannot_access_crm(): void
    {
        foreach ([3, 4] as $roleId) {
            $this->actingAsRole($roleId);

            $this->getJson('/api/v1/crm/customers')->assertForbidden();
            $this->getJson("/api/v1/crm/customers/{$this->customer->id_customer}")->assertForbidden();
            $this->postJson('/api/v1/crm/customers', ['nama_customer' => 'X'])->assertForbidden();
            $this->getJson('/api/v1/crm/promotions')->assertForbidden();
            $this->postJson('/api/v1/crm/promotions/calculate', [
                'kode_promo' => 'PROMO1',
                'total_belanja' => 50000,
            ])->assertForbidden();
        }
    }

    public function test_manajer_has_read_only_access_to_crm(): void
    {
        $this->actingAsRole(5);

        $this->getJson('/api/v1/crm/customers')->assertOk();
        $this->getJson("/api/v1/crm/customers/{$this->customer->id_customer}")->assertOk();
        $this->getJson("/api/v1/crm/customers/{$this->customer->id_customer}/transactions")->assertOk();
        $this->getJson('/api/v1/crm/promotions')->assertOk();
        $this->getJson("/api/v1/crm/promotions/{$this->promotion->id_promotion}")->assertOk();
        $this->getJson('/api/v1/crm/promotions/eligible?total_belanja=50000')->assertOk();

        // Mutations forbidden for Manajer
        $this->postJson('/api/v1/crm/customers', ['nama_customer' => 'Baru'])->assertForbidden();
        $this->putJson("/api/v1/crm/customers/{$this->customer->id_customer}", ['nama_customer' => 'Edit'])->assertForbidden();
        $this->deleteJson("/api/v1/crm/customers/{$this->customer->id_customer}")->assertForbidden();
        $this->patchJson("/api/v1/crm/customers/{$this->customer->id_customer}/upgrade-member")->assertForbidden();
        $this->postJson('/api/v1/crm/promotions', [])->assertForbidden();
        $this->patchJson("/api/v1/crm/promotions/{$this->promotion->id_promotion}/status", ['status' => 'nonaktif'])->assertForbidden();
    }

    public function test_kasir_can_register_member_and_check_promos_but_cannot_manage_master_promos_or_delete(): void
    {
        $this->actingAsRole(2);

        // Allowed for Kasir
        $this->getJson('/api/v1/crm/customers')->assertOk();
        $this->postJson('/api/v1/crm/customers', [
            'nama_customer' => 'Member Baru Kasir',
            'tipe_pelanggan' => 'member',
        ])->assertCreated();
        $this->getJson('/api/v1/crm/promotions')->assertOk();
        $this->postJson('/api/v1/crm/promotions/calculate', [
            'kode_promo' => 'PROMO1',
            'total_belanja' => 50000,
        ])->assertOk();

        // Forbidden for Kasir
        $this->putJson("/api/v1/crm/customers/{$this->customer->id_customer}", ['nama_customer' => 'Ubah'])->assertForbidden();
        $this->deleteJson("/api/v1/crm/customers/{$this->customer->id_customer}")->assertForbidden();
        $this->postJson('/api/v1/crm/promotions', [
            'kode_promo' => 'KASIRPROMO',
            'nama_promo' => 'Promo Kasir',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'target_pelanggan' => 'semua',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ])->assertForbidden();
        $this->putJson("/api/v1/crm/promotions/{$this->promotion->id_promotion}", ['nama_promo' => 'Edit'])->assertForbidden();
        $this->patchJson("/api/v1/crm/promotions/{$this->promotion->id_promotion}/status", ['status' => 'nonaktif'])->assertForbidden();
        $this->deleteJson("/api/v1/crm/promotions/{$this->promotion->id_promotion}")->assertForbidden();
    }
}
