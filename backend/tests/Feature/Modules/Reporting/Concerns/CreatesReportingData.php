<?php

namespace Tests\Feature\Modules\Reporting\Concerns;

use App\Modules\Auth\Models\User;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use App\Modules\Inventory\Models\Item;
use App\Modules\Sales\Models\Sale;
use App\Modules\Sales\Models\SaleDetail;
use App\Modules\SCM\Models\Order;
use App\Modules\SCM\Models\OrderDetail;
use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\CustomerType;
use App\Shared\Enums\DiscountType;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\PaymentMethod;
use App\Shared\Enums\PromotionTarget;
use App\Shared\Enums\SaleStatus;
use App\Shared\Enums\UserRole;
use Database\Seeders\RoleSeeder;

trait CreatesReportingData
{
    private function createUser(UserRole $role): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->withRole($role)->create();
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function makeSupplier(array $overrides = []): Supplier
    {
        static $seq = 0;
        $seq++;

        return Supplier::query()->create(array_merge([
            'kode_supplier' => sprintf('SUP-R%04d', $seq),
            'nama_supplier' => 'PT Supplier Reporting '.$seq,
            'kontak_person' => 'PIC '.$seq,
            'no_telepon' => '08120000'.sprintf('%04d', $seq),
            'email' => 'supplier'.$seq.'@reporting.test',
            'alamat' => 'Bekasi',
            'status' => ActiveStatus::Aktif,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeItem(array $overrides = []): Item
    {
        return Item::factory()->create($overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeCustomer(array $overrides = []): Customer
    {
        static $seq = 0;
        $seq++;

        return Customer::query()->create(array_merge([
            'kode_customer' => sprintf('MBR-R%04d', $seq),
            'nama_customer' => 'Pelanggan Reporting '.$seq,
            'no_telepon' => '08130000'.sprintf('%04d', $seq),
            'email' => 'customer'.$seq.'@reporting.test',
            'alamat' => 'Bekasi',
            'tipe_pelanggan' => CustomerType::Umum,
            'poin_member' => 0,
            'tanggal_daftar' => '2026-01-01',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePromotion(array $overrides = []): Promotion
    {
        static $seq = 0;
        $seq++;

        return Promotion::query()->create(array_merge([
            'kode_promo' => sprintf('PRM-R%04d', $seq),
            'nama_promo' => 'Promo Reporting '.$seq,
            'tipe_diskon' => DiscountType::Nominal,
            'nilai_diskon' => 5000,
            'min_belanja' => 0,
            'target_pelanggan' => PromotionTarget::Semua,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => ActiveStatus::Aktif,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>  $details
     */
    private function makeSale(array $overrides = [], array $details = []): Sale
    {
        static $seq = 0;
        $seq++;

        $sale = Sale::query()->create(array_merge([
            'no_transaksi' => sprintf('TRX-R%05d', $seq),
            'id_customer' => null,
            'id_user' => null,
            'tanggal_transaksi' => '2026-12-15 10:00:00',
            'total_belanja' => 0,
            'id_promotion' => null,
            'diskon' => 0,
            'total_bayar' => 0,
            'metode_pembayaran' => PaymentMethod::Tunai,
            'status' => SaleStatus::Lunas,
        ], $overrides));

        foreach ($details as $detail) {
            SaleDetail::query()->create(array_merge([
                'id_sale' => $sale->id_sale,
                'qty' => 1,
                'harga_jual' => 0,
                'subtotal' => 0,
            ], $detail));
        }

        return $sale;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>  $details
     */
    private function makeOrder(array $overrides = [], array $details = []): Order
    {
        static $seq = 0;
        $seq++;

        $order = Order::query()->create(array_merge([
            'no_order' => sprintf('PO-R%05d', $seq),
            'id_supplier' => $this->makeSupplier()->id_supplier,
            'id_user' => null,
            'tanggal_order' => '2026-12-15 10:00:00',
            'total_order' => 0,
            'status' => OrderStatus::Pending,
            'keterangan' => null,
        ], $overrides));

        foreach ($details as $detail) {
            OrderDetail::query()->create(array_merge([
                'id_order' => $order->id_order,
                'qty' => 1,
                'harga_beli' => 0,
                'subtotal' => 0,
            ], $detail));
        }

        return $order;
    }
}
