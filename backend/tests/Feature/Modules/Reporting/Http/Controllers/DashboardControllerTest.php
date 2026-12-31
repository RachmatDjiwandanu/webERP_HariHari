<?php

namespace Tests\Feature\Modules\Reporting\Http\Controllers;

use App\Modules\Inventory\Models\Item;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\SaleStatus;
use App\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Modules\Reporting\Concerns\CreatesReportingData;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use CreatesReportingData;
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{UserRole}>
     */
    public static function allowedRoles(): array
    {
        return [
            'Admin' => [UserRole::Admin],
            'Staff Gudang' => [UserRole::StaffGudang],
            'Staff Pembelian' => [UserRole::StaffPembelian],
            'Manajer' => [UserRole::Manajer],
        ];
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function forbiddenRoles(): array
    {
        return [
            'Kasir' => [UserRole::Kasir],
        ];
    }

    public function test_unauthenticated_dashboard_request_returns_401(): void
    {
        $this->getJson('/api/v1/dashboard/summary')->assertUnauthorized();
    }

    #[DataProvider('allowedRoles')]
    public function test_allowed_roles_can_open_dashboard_summary(UserRole $role): void
    {
        $user = $this->createUser($role);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('message', 'Ringkasan dashboard berhasil diambil.')
            ->assertJsonStructure([
                'data' => [
                    'period' => ['start_date', 'end_date'],
                    'trend_period',
                    'kpi' => ['penjualan', 'pembelian', 'stok', 'stok_minimum'],
                    'trend',
                    'stok_minimum',
                    'aktivitas_terkini',
                ],
                'message',
                'meta',
            ]);
    }

    #[DataProvider('forbiddenRoles')]
    public function test_forbidden_roles_cannot_open_dashboard_summary(UserRole $role): void
    {
        $user = $this->createUser($role);

        $this->withToken($this->tokenFor($user))
            ->getJson('/api/v1/dashboard/summary')
            ->assertForbidden();
    }

    public function test_dashboard_summary_calculates_kpis_trends_low_stock_and_recent_activities(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 12:00:00'));

        $admin = $this->createUser(UserRole::Admin);
        $supplier = $this->makeSupplier(['nama_supplier' => 'PT Sumber Makmur']);

        $itemA = $this->makeItem([
            'kode_barcode' => 'DASH-A',
            'nama_item' => 'Beras Premium',
            'id_supplier' => $supplier->id_supplier,
            'stok_sekarang' => 10,
            'stok_minimum' => 5,
            'harga_beli' => 1000,
        ]);
        $itemB = $this->makeItem([
            'kode_barcode' => 'DASH-B',
            'nama_item' => 'Minyak Goreng',
            'id_supplier' => $supplier->id_supplier,
            'stok_sekarang' => 2,
            'stok_minimum' => 10,
            'harga_beli' => 2000,
        ]);
        $itemC = $this->makeItem([
            'kode_barcode' => 'DASH-C',
            'nama_item' => 'Gula Pasir',
            'id_supplier' => $supplier->id_supplier,
            'stok_sekarang' => 0,
            'stok_minimum' => 3,
            'harga_beli' => 4000,
        ]);
        $this->makeItem([
            'kode_barcode' => 'DASH-D',
            'nama_item' => 'Tepung Terigu',
            'id_supplier' => $supplier->id_supplier,
            'stok_sekarang' => 8,
            'stok_minimum' => 10,
            'harga_beli' => 500,
        ]);

        $this->makeSale([
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'total_bayar' => 100000,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-20 10:00:00',
            'total_bayar' => 50000,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-31 09:00:00',
            'total_bayar' => 11111,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-15 10:00:00',
            'total_bayar' => 40000,
            'status' => SaleStatus::Pending,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-11-20 10:00:00',
            'total_bayar' => 80000,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-16 10:00:00',
            'total_bayar' => 70000,
            'status' => SaleStatus::Batal,
        ]);

        $this->makeOrder([
            'id_supplier' => $supplier->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => '2026-12-05 10:00:00',
            'total_order' => 60000,
            'status' => OrderStatus::Selesai,
        ]);
        $this->makeOrder([
            'id_supplier' => $supplier->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => '2026-12-06 10:00:00',
            'total_order' => 30000,
            'status' => OrderStatus::Pending,
        ]);
        $this->makeOrder([
            'id_supplier' => $supplier->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => '2026-12-31 08:00:00',
            'total_order' => 22222,
            'status' => OrderStatus::Selesai,
        ]);
        $this->makeOrder([
            'id_supplier' => $supplier->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => '2026-11-10 10:00:00',
            'total_order' => 20000,
            'status' => OrderStatus::Selesai,
        ]);

        $token = $this->tokenFor($admin);

        $response = $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary?start_date=2026-12-01&end_date=2026-12-31&trend_period=7d')
            ->assertOk();

        $response->assertJsonPath('data.period.start_date', '2026-12-01')
            ->assertJsonPath('data.period.end_date', '2026-12-31')
            ->assertJsonPath('data.trend_period', '7d')
            ->assertJsonPath('data.kpi.penjualan.total', 161111)
            ->assertJsonPath('data.kpi.penjualan.jumlah_transaksi', 3)
            ->assertJsonPath('data.kpi.penjualan.pertumbuhan_persen', 101.4)
            ->assertJsonPath('data.kpi.pembelian.total', 82222)
            ->assertJsonPath('data.kpi.pembelian.jumlah_po', 3)
            ->assertJsonPath('data.kpi.pembelian.po_aktif', 1)
            ->assertJsonPath('data.kpi.stok.total_unit', 20)
            ->assertJsonPath('data.kpi.stok.total_produk', 4)
            ->assertJsonPath('data.kpi.stok.nilai_persediaan', 18000)
            ->assertJsonPath('data.kpi.stok_minimum.total', 3)
            ->assertJsonPath('data.kpi.stok_minimum.kritis', 2)
            ->assertJsonPath('data.kpi.stok_minimum.menipis', 1)
            ->assertJsonPath('data.kpi.stok_minimum.habis', 1);

        $response->assertJsonCount(7, 'data.trend')
            ->assertJsonPath('data.trend.6.key', '2026-12-31')
            ->assertJsonPath('data.trend.6.penjualan', 11111)
            ->assertJsonPath('data.trend.6.pembelian', 22222);

        $response->assertJsonCount(3, 'data.stok_minimum')
            ->assertJsonPath('data.stok_minimum.0.kode_barcode', 'DASH-C')
            ->assertJsonPath('data.stok_minimum.0.is_habis', true)
            ->assertJsonPath('data.stok_minimum.0.status', 'kritis')
            ->assertJsonPath('data.stok_minimum.1.kode_barcode', 'DASH-B')
            ->assertJsonPath('data.stok_minimum.1.status', 'kritis')
            ->assertJsonPath('data.stok_minimum.2.kode_barcode', 'DASH-D')
            ->assertJsonPath('data.stok_minimum.2.status', 'menipis');

        $response->assertJsonCount(10, 'data.aktivitas_terkini')
            ->assertJsonPath('data.aktivitas_terkini.0.jenis', 'penjualan')
            ->assertJsonPath('data.aktivitas_terkini.0.pihak', 'Pelanggan Umum')
            ->assertJsonPath('data.aktivitas_terkini.0.no_referensi', 'TRX-R00003');

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary?start_date=2026-12-01&end_date=2026-12-31&trend_period=30d')
            ->assertOk()
            ->assertJsonCount(30, 'data.trend');

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary?start_date=2026-12-01&end_date=2026-12-31&trend_period=12m')
            ->assertOk()
            ->assertJsonCount(12, 'data.trend')
            ->assertJsonPath('data.trend.11.key', '2026-12')
            ->assertJsonPath('data.trend.11.penjualan', 161111)
            ->assertJsonPath('data.trend.11.pembelian', 82222);

        $this->assertDatabaseCount('items', 4);
        $this->assertInstanceOf(Item::class, $itemA);

        $this->travelBack();
    }

    public function test_dashboard_defaults_to_current_month_and_validates_filters(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 12:00:00'));
        $admin = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($admin);

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.period.start_date', '2026-12-01')
            ->assertJsonPath('data.period.end_date', '2026-12-31')
            ->assertJsonPath('data.trend_period', '7d')
            ->assertJsonPath('data.trend.6.key', '2026-12-31');

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary?start_date=2026-12-31&end_date=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);

        $this->withToken($token)
            ->getJson('/api/v1/dashboard/summary?start_date=31-12-2026&trend_period=90d')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_date', 'trend_period']);

        $this->travelBack();
    }
}
