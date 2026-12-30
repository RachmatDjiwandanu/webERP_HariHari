<?php

namespace Tests\Feature\CRM;

use App\Modules\CRM\Enums\CustomerType;
use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use Database\Seeders\CrmSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\CRM\Concerns\SetsUpCrmTestSchema;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpCrmTestSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpCrmSupportingSchema();
    }

    public function test_admin_can_crud_customers_with_auto_and_manual_codes(): void
    {
        $this->actingAsRole(1);

        // Create umum (auto-generated CUST-0001)
        $umumRes = $this->postJson('/api/v1/crm/customers', [
            'nama_customer' => 'Joko Umum',
            'no_telepon' => '0811111111',
            'tipe_pelanggan' => 'umum',
            'poin_member' => 50, // ignored for umum
        ]);

        $umumRes->assertCreated()
            ->assertJsonPath('data.kode_customer', 'CUST-0001')
            ->assertJsonPath('data.tipe_pelanggan', 'umum')
            ->assertJsonPath('data.poin_member', 0);

        // Create member (auto-generated MBR-0001 + default tanggal_daftar)
        $memberRes = $this->postJson('/api/v1/crm/customers', [
            'nama_customer' => 'Sari Member',
            'email' => 'sari@example.com',
            'tipe_pelanggan' => 'member',
        ]);

        $memberRes->assertCreated()
            ->assertJsonPath('data.kode_customer', 'MBR-0001')
            ->assertJsonPath('data.tipe_pelanggan', 'member')
            ->assertJsonPath('data.tanggal_daftar', now()->toDateString());

        $memberId = $memberRes->json('data.id_customer');

        // Create with manual code override (auto-uppercased)
        $manualRes = $this->postJson('/api/v1/crm/customers', [
            'kode_customer' => 'vip-009',
            'nama_customer' => 'Hendra VIP',
            'tipe_pelanggan' => 'member',
        ]);

        $manualRes->assertCreated()
            ->assertJsonPath('data.kode_customer', 'VIP-009');

        // Duplicate code rejected
        $this->postJson('/api/v1/crm/customers', [
            'kode_customer' => 'VIP-009',
            'nama_customer' => 'Duplikat',
            'tipe_pelanggan' => 'member',
        ])->assertUnprocessable()->assertJsonValidationErrors(['kode_customer']);

        // List with filter & search
        $this->getJson('/api/v1/crm/customers?tipe_pelanggan=member&search=Sari')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_customer', 'Sari Member')
            ->assertJsonPath('meta.summary.total_customers', 3)
            ->assertJsonPath('meta.summary.total_members', 2)
            ->assertJsonPath('meta.summary.total_umum', 1);

        // Update customer
        $this->putJson("/api/v1/crm/customers/{$memberId}", [
            'nama_customer' => 'Sari Dewi Member',
            'alamat' => 'Bekasi Timur',
        ])->assertOk()
            ->assertJsonPath('data.nama_customer', 'Sari Dewi Member')
            ->assertJsonPath('data.alamat', 'Bekasi Timur');

        // Delete customer
        $this->deleteJson("/api/v1/crm/customers/{$memberId}")
            ->assertOk();

        $this->assertDatabaseMissing('customers', ['id_customer' => $memberId]);
    }

    public function test_can_upgrade_umum_customer_to_member(): void
    {
        $this->actingAsRole(2); // Kasir

        $customer = Customer::query()->create([
            'kode_customer' => 'CUST-0001',
            'nama_customer' => 'Dewi Umum',
            'tipe_pelanggan' => CustomerType::Umum->value,
        ]);

        $this->patchJson("/api/v1/crm/customers/{$customer->id_customer}/upgrade-member", [
            'tanggal_daftar' => '2026-12-28',
        ])->assertOk()
            ->assertJsonPath('data.tipe_pelanggan', 'member')
            ->assertJsonPath('data.tanggal_daftar', '2026-12-28');

        // Upgrading an already-member fails with 422
        $this->patchJson("/api/v1/crm/customers/{$customer->id_customer}/upgrade-member")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipe_pelanggan']);
    }

    public function test_points_endpoints_support_earn_add_and_redeem(): void
    {
        $member = Customer::query()->create([
            'kode_customer' => 'MBR-0001',
            'nama_customer' => 'Rudi Member',
            'tipe_pelanggan' => CustomerType::Member->value,
            'poin_member' => 10,
            'tanggal_daftar' => '2026-12-01',
        ]);

        // Kasir earns points from Rp 55.000 purchase (+5 points -> 15)
        $this->actingAsRole(2);
        $this->postJson("/api/v1/crm/customers/{$member->id_customer}/points", [
            'operation' => 'earn',
            'amount' => 55000,
        ])->assertOk()
            ->assertJsonPath('data.poin_member', 15)
            ->assertJsonPath('meta.points_changed', 5);

        // Kasir cannot manually add points
        $this->postJson("/api/v1/crm/customers/{$member->id_customer}/points", [
            'operation' => 'add',
            'points' => 20,
        ])->assertForbidden();

        // Kasir can redeem points (-5 -> 10)
        $this->postJson("/api/v1/crm/customers/{$member->id_customer}/points", [
            'operation' => 'redeem',
            'points' => 5,
        ])->assertOk()
            ->assertJsonPath('data.poin_member', 10)
            ->assertJsonPath('meta.points_changed', -5);

        // Admin can manually add points (+25 -> 35)
        $this->actingAsRole(1);
        $this->postJson("/api/v1/crm/customers/{$member->id_customer}/points", [
            'operation' => 'add',
            'points' => 25,
        ])->assertOk()
            ->assertJsonPath('data.poin_member', 35)
            ->assertJsonPath('meta.points_changed', 25);

        // Redeem more than balance returns 422
        $this->postJson("/api/v1/crm/customers/{$member->id_customer}/points", [
            'operation' => 'redeem',
            'points' => 100,
        ])->assertUnprocessable()->assertJsonValidationErrors(['points']);
    }

    public function test_returns_customer_detail_summary_and_transaction_history(): void
    {
        $this->actingAsRole(5); // Manajer

        $customer = Customer::query()->create([
            'kode_customer' => 'MBR-0010',
            'nama_customer' => 'Nadia Loyal',
            'tipe_pelanggan' => CustomerType::Member->value,
            'poin_member' => 40,
            'tanggal_daftar' => '2026-10-01',
        ]);

        $promo = Promotion::query()->create([
            'kode_promo' => 'MEMBER10',
            'nama_promo' => 'Diskon Member 10%',
            'tipe_diskon' => DiscountType::Persen->value,
            'nilai_diskon' => 10,
            'min_belanja' => 50000,
            'target_pelanggan' => PromotionTarget::Member->value,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => PromotionStatus::Aktif->value,
        ]);

        $itemId = DB::table('items')->insertGetId([
            'kode_barcode' => '8991001001',
            'nama_item' => 'Beras Pandan Wangi 5kg',
            'satuan' => 'sak',
            'harga_jual' => 75000,
        ]);

        $saleId = DB::table('sales')->insertGetId([
            'no_transaksi' => 'TRX-202612-0001',
            'id_customer' => $customer->id_customer,
            'tanggal_transaksi' => '2026-12-20 10:15:00',
            'total_belanja' => 150000,
            'id_promotion' => $promo->id_promotion,
            'diskon' => 15000,
            'total_bayar' => 135000,
            'metode_pembayaran' => 'qris',
            'status' => 'lunas',
        ]);

        DB::table('sale_details')->insert([
            'id_sale' => $saleId,
            'id_item' => $itemId,
            'qty' => 2,
            'harga_jual' => 75000,
            'subtotal' => 150000,
        ]);

        // Cancelled sale should not be included in lunas summary
        DB::table('sales')->insert([
            'no_transaksi' => 'TRX-202612-0002',
            'id_customer' => $customer->id_customer,
            'tanggal_transaksi' => '2026-12-21 11:00:00',
            'total_belanja' => 50000,
            'diskon' => 0,
            'total_bayar' => 50000,
            'metode_pembayaran' => 'tunai',
            'status' => 'batal',
        ]);

        $this->getJson("/api/v1/crm/customers/{$customer->id_customer}")
            ->assertOk()
            ->assertJsonPath('data.summary.total_transaksi', 1)
            ->assertJsonPath('data.summary.total_belanja', 135000);

        $this->getJson("/api/v1/crm/customers/{$customer->id_customer}/transactions?status=lunas")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.no_transaksi', 'TRX-202612-0001')
            ->assertJsonPath('data.0.promotion.kode_promo', 'MEMBER10')
            ->assertJsonPath('data.0.details.0.nama_item', 'Beras Pandan Wangi 5kg')
            ->assertJsonPath('data.0.details.0.qty', 2)
            ->assertJsonPath('meta.summary.total_transaksi', 1);
    }

    public function test_crm_seeder_is_idempotent(): void
    {
        $this->seed(CrmSeeder::class);
        $this->seed(CrmSeeder::class);

        $this->assertSame(3, Customer::query()->count());
        $this->assertSame(3, Promotion::query()->count());
    }
}
