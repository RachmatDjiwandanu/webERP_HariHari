<?php

namespace Tests\Feature\Modules\Reporting\Http\Controllers;

use App\Modules\Inventory\Models\Category;
use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\ActiveStatus;
use App\Shared\Enums\CustomerType;
use App\Shared\Enums\MutationType;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\PaymentMethod;
use App\Shared\Enums\SaleStatus;
use App\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Modules\Reporting\Concerns\CreatesReportingData;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use CreatesReportingData;
    use LazilyRefreshDatabase;

    public function test_sales_report_calculates_summary_and_applies_filters_sort_and_pagination(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $kasir = $this->createUser(UserRole::Kasir);
        $customer = $this->makeCustomer(['nama_customer' => 'Budi Santoso']);

        $item1 = $this->makeItem();
        $item2 = $this->makeItem();

        $sale1 = $this->makeSale([
            'no_transaksi' => 'TRX-S-001',
            'id_customer' => $customer->id_customer,
            'id_user' => $kasir->id_user,
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'total_belanja' => 50000,
            'diskon' => 5000,
            'total_bayar' => 45000,
            'metode_pembayaran' => PaymentMethod::Tunai,
            'status' => SaleStatus::Lunas,
        ], [
            ['id_item' => $item1->id_item, 'qty' => 2, 'harga_jual' => 15000, 'subtotal' => 30000],
            ['id_item' => $item2->id_item, 'qty' => 1, 'harga_jual' => 20000, 'subtotal' => 20000],
        ]);
        $sale2 = $this->makeSale([
            'no_transaksi' => 'TRX-S-002',
            'tanggal_transaksi' => '2026-12-20 11:00:00',
            'total_belanja' => 30000,
            'total_bayar' => 30000,
            'metode_pembayaran' => PaymentMethod::Qris,
            'status' => SaleStatus::Lunas,
        ]);
        $this->makeSale([
            'no_transaksi' => 'TRX-S-003',
            'tanggal_transaksi' => '2026-11-15 10:00:00',
            'total_belanja' => 70000,
            'total_bayar' => 70000,
        ]);
        $sale4 = $this->makeSale([
            'no_transaksi' => 'TRX-S-004',
            'id_user' => $kasir->id_user,
            'tanggal_transaksi' => '2026-12-12 09:00:00',
            'total_belanja' => 25000,
            'total_bayar' => 25000,
            'status' => SaleStatus::Pending,
        ]);

        $token = $this->tokenFor($admin);
        $base = '/api/v1/reports/sales?start_date=2026-12-01&end_date=2026-12-31';

        $response = $this->withToken($token)->getJson($base)->assertOk();

        $response->assertJsonPath('message', 'Laporan penjualan berhasil diambil.')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.summary.total_transaksi', 3)
            ->assertJsonPath('meta.summary.total_penjualan', 75000)
            ->assertJsonPath('meta.summary.total_diskon', 5000)
            ->assertJsonPath('meta.summary.total_produk', 3)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.no_transaksi', 'TRX-S-002')
            ->assertJsonPath('data.1.no_transaksi', 'TRX-S-004')
            ->assertJsonPath('data.2.no_transaksi', 'TRX-S-001')
            ->assertJsonPath('data.2.id_sale', $sale1->id_sale)
            ->assertJsonPath('data.2.nama_kasir', $kasir->nama_lengkap)
            ->assertJsonPath('data.2.nama_customer', 'Budi Santoso')
            ->assertJsonPath('data.2.jumlah_produk', 3)
            ->assertJsonPath('data.2.total_belanja', 50000)
            ->assertJsonPath('data.2.diskon', 5000)
            ->assertJsonPath('data.2.total_bayar', 45000)
            ->assertJsonPath('data.2.metode_pembayaran', 'tunai')
            ->assertJsonPath('data.2.status', 'lunas');

        $this->withToken($token)->getJson($base.'&status=lunas')->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total_transaksi', 2)
            ->assertJsonPath('meta.summary.total_penjualan', 75000)
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->getJson($base.'&metode_pembayaran=qris')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.no_transaksi', 'TRX-S-002')
            ->assertJsonPath('data.0.id_sale', $sale2->id_sale);

        $this->withToken($token)->getJson($base.'&search=Budi')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.no_transaksi', 'TRX-S-001');

        $this->withToken($token)->getJson($base.'&id_user='.$kasir->id_user)->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->getJson($base.'&sort_by=total_bayar&sort_dir=asc')->assertOk()
            ->assertJsonPath('data.0.no_transaksi', 'TRX-S-004')
            ->assertJsonPath('data.1.no_transaksi', 'TRX-S-002')
            ->assertJsonPath('data.2.no_transaksi', 'TRX-S-001');

        $this->withToken($token)->getJson($base.'&per_page=1&page=2')->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.no_transaksi', 'TRX-S-004')
            ->assertJsonPath('data.0.id_sale', $sale4->id_sale);

        $this->withToken($token)->getJson('/api/v1/reports/sales?start_date=2026-12-31&end_date=2026-12-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);

        $this->withToken($token)->getJson('/api/v1/reports/sales?status=unknown&sort_by=unknown&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'sort_by', 'per_page']);
    }

    public function test_purchases_report_aggregates_completed_orders_and_receipt_dates(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $supplierA = $this->makeSupplier(['nama_supplier' => 'PT Alfa Sembako']);
        $supplierB = $this->makeSupplier(['nama_supplier' => 'PT Beta Minuman']);
        $item1 = $this->makeItem();
        $item2 = $this->makeItem();

        $po1 = $this->makeOrder([
            'no_order' => 'PO-R-001',
            'id_supplier' => $supplierA->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => '2026-12-05 10:00:00',
            'total_order' => 60000,
            'status' => OrderStatus::Selesai,
        ], [
            ['id_item' => $item1->id_item, 'qty' => 3, 'harga_beli' => 10000, 'subtotal' => 30000],
            ['id_item' => $item2->id_item, 'qty' => 2, 'harga_beli' => 15000, 'subtotal' => 30000],
        ]);
        $po2 = $this->makeOrder([
            'no_order' => 'PO-R-002',
            'id_supplier' => $supplierB->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => '2026-12-06 10:00:00',
            'total_order' => 30000,
            'status' => OrderStatus::Pending,
        ], [
            ['id_item' => $item1->id_item, 'qty' => 1, 'harga_beli' => 30000, 'subtotal' => 30000],
        ]);
        $this->makeOrder([
            'no_order' => 'PO-R-003',
            'id_supplier' => $supplierA->id_supplier,
            'tanggal_order' => '2026-11-10 10:00:00',
            'total_order' => 20000,
            'status' => OrderStatus::Selesai,
        ]);

        StockMutation::factory()->create([
            'id_item' => $item1->id_item,
            'jenis_mutasi' => MutationType::Masuk,
            'no_referensi' => $po1->no_order,
            'stok_awal' => 0,
            'qty' => 3,
            'stok_akhir' => 3,
            'tanggal_mutasi' => '2026-12-06 09:00:00',
        ]);

        $token = $this->tokenFor($admin);
        $base = '/api/v1/reports/purchases?start_date=2026-12-01&end_date=2026-12-31';

        $response = $this->withToken($token)->getJson($base)->assertOk();

        $response->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total_po', 2)
            ->assertJsonPath('meta.summary.total_pembelian', 60000)
            ->assertJsonPath('meta.summary.po_aktif', 1)
            ->assertJsonPath('meta.summary.po_selesai', 1)
            ->assertJsonPath('meta.summary.total_produk', 6)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.no_order', 'PO-R-002')
            ->assertJsonPath('data.0.id_order', $po2->id_order)
            ->assertJsonPath('data.0.tanggal_penerimaan', null)
            ->assertJsonPath('data.1.no_order', 'PO-R-001')
            ->assertJsonPath('data.1.id_order', $po1->id_order)
            ->assertJsonPath('data.1.jumlah_produk', 5)
            ->assertJsonPath('data.1.tanggal_penerimaan', '2026-12-06T09:00:00+07:00')
            ->assertJsonPath('data.1.nama_supplier', 'PT Alfa Sembako')
            ->assertJsonPath('data.1.nama_petugas', $admin->nama_lengkap)
            ->assertJsonPath('data.1.status', 'selesai');

        $this->withToken($token)->getJson($base.'&id_supplier='.$supplierA->id_supplier)->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.summary.total_pembelian', 60000)
            ->assertJsonPath('meta.summary.po_aktif', 0)
            ->assertJsonPath('data.0.no_order', 'PO-R-001');

        $this->withToken($token)->getJson($base.'&status=pending')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.summary.total_pembelian', 0)
            ->assertJsonPath('meta.summary.po_aktif', 1)
            ->assertJsonPath('data.0.no_order', 'PO-R-002');

        $this->withToken($token)->getJson($base.'&search=Alfa')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.no_order', 'PO-R-001');

        $this->withToken($token)->getJson('/api/v1/reports/purchases?status=unknown')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_inventory_report_classifies_stock_status_and_applies_category_filter(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $categoryA = Category::factory()->create(['nama_kategori' => 'Sembako']);
        $categoryB = Category::factory()->create(['nama_kategori' => 'Minuman']);

        $this->makeItem([
            'kode_barcode' => 'INV-AMAN-A',
            'nama_item' => 'Beras',
            'id_kategori' => $categoryA->id_kategori,
            'stok_sekarang' => 10,
            'stok_minimum' => 5,
            'harga_beli' => 1000,
        ]);
        $this->makeItem([
            'kode_barcode' => 'INV-MENIPIS',
            'nama_item' => 'Minyak',
            'id_kategori' => $categoryA->id_kategori,
            'stok_sekarang' => 6,
            'stok_minimum' => 10,
            'harga_beli' => 2000,
        ]);
        $this->makeItem([
            'kode_barcode' => 'INV-KRITIS',
            'nama_item' => 'Gula',
            'id_kategori' => $categoryA->id_kategori,
            'stok_sekarang' => 4,
            'stok_minimum' => 10,
            'harga_beli' => 3000,
        ]);
        $this->makeItem([
            'kode_barcode' => 'INV-HABIS',
            'nama_item' => 'Tepung',
            'id_kategori' => $categoryA->id_kategori,
            'stok_sekarang' => 0,
            'stok_minimum' => 5,
            'harga_beli' => 4000,
        ]);
        $this->makeItem([
            'kode_barcode' => 'INV-AMAN-B',
            'nama_item' => 'Teh Botol',
            'id_kategori' => $categoryB->id_kategori,
            'stok_sekarang' => 20,
            'stok_minimum' => 10,
            'harga_beli' => 500,
        ]);

        $token = $this->tokenFor($admin);

        $response = $this->withToken($token)->getJson('/api/v1/reports/inventory')->assertOk();

        $response->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.summary.total_produk', 5)
            ->assertJsonPath('meta.summary.total_stok', 40)
            ->assertJsonPath('meta.summary.nilai_persediaan', 44000)
            ->assertJsonPath('meta.summary.stok_minimum', 3)
            ->assertJsonPath('meta.summary.kritis', 2)
            ->assertJsonPath('meta.summary.menipis', 1)
            ->assertJsonPath('meta.summary.habis', 1)
            ->assertJsonPath('meta.summary.aman', 2)
            ->assertJsonCount(5, 'data');

        $this->withToken($token)->getJson('/api/v1/reports/inventory?status_stok=kritis')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.summary.total_produk', 5)
            ->assertJsonPath('data.0.kode_barcode', 'INV-KRITIS')
            ->assertJsonPath('data.0.status_stok', 'kritis')
            ->assertJsonPath('data.0.stok_menipis', true)
            ->assertJsonPath('data.0.kategori', 'Sembako');

        $this->withToken($token)->getJson('/api/v1/reports/inventory?status_stok=habis')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.kode_barcode', 'INV-HABIS')
            ->assertJsonPath('data.0.status_stok', 'habis');

        $this->withToken($token)->getJson('/api/v1/reports/inventory?status_stok=menipis')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.kode_barcode', 'INV-MENIPIS')
            ->assertJsonPath('data.0.status_stok', 'menipis');

        $this->withToken($token)->getJson('/api/v1/reports/inventory?status_stok=aman')->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)->getJson('/api/v1/reports/inventory?id_kategori='.$categoryA->id_kategori)->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.summary.total_produk', 4)
            ->assertJsonPath('meta.summary.total_stok', 20)
            ->assertJsonPath('meta.summary.nilai_persediaan', 34000)
            ->assertJsonPath('meta.summary.stok_minimum', 3)
            ->assertJsonPath('meta.summary.kritis', 2)
            ->assertJsonPath('meta.summary.menipis', 1)
            ->assertJsonPath('meta.summary.aman', 1);

        $this->withToken($token)->getJson('/api/v1/reports/inventory?search=INV-AMAN-B')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama_item', 'Teh Botol');

        $this->withToken($token)->getJson('/api/v1/reports/inventory?sort_by=stok_sekarang&sort_dir=desc')->assertOk()
            ->assertJsonPath('data.0.kode_barcode', 'INV-AMAN-B');

        $this->withToken($token)->getJson('/api/v1/reports/inventory?status_stok=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status_stok']);
    }

    public function test_stock_mutations_report_resolves_source_and_officer_with_filters(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $gudang = $this->createUser(UserRole::StaffGudang);
        $kasir = $this->createUser(UserRole::Kasir);
        $supplier = $this->makeSupplier(['nama_supplier' => 'PT Sumber Rejeki']);
        $customer = $this->makeCustomer(['nama_customer' => 'Siti Aminah']);
        $item = $this->makeItem(['nama_item' => 'Kecap Manis']);

        $this->makeOrder([
            'no_order' => 'PO-MUT-001',
            'id_supplier' => $supplier->id_supplier,
            'id_user' => $gudang->id_user,
            'tanggal_order' => '2026-12-04 10:00:00',
            'total_order' => 100000,
            'status' => OrderStatus::Selesai,
        ]);
        $this->makeSale([
            'no_transaksi' => 'TRX-MUT-001',
            'id_customer' => $customer->id_customer,
            'id_user' => $kasir->id_user,
            'tanggal_transaksi' => '2026-12-09 10:00:00',
            'total_bayar' => 50000,
            'status' => SaleStatus::Lunas,
        ]);

        StockMutation::factory()->create([
            'id_item' => $item->id_item,
            'jenis_mutasi' => MutationType::Masuk,
            'no_referensi' => 'PO-MUT-001',
            'stok_awal' => 0,
            'qty' => 10,
            'stok_akhir' => 10,
            'tanggal_mutasi' => '2026-12-05 09:00:00',
            'keterangan' => 'Penerimaan PO',
        ]);
        StockMutation::factory()->create([
            'id_item' => $item->id_item,
            'jenis_mutasi' => MutationType::Keluar,
            'no_referensi' => 'TRX-MUT-001',
            'stok_awal' => 10,
            'qty' => 3,
            'stok_akhir' => 7,
            'tanggal_mutasi' => '2026-12-10 10:00:00',
            'keterangan' => 'Penjualan kasir',
        ]);
        StockMutation::factory()->create([
            'id_item' => $item->id_item,
            'jenis_mutasi' => MutationType::Masuk,
            'no_referensi' => 'ADJ-001',
            'stok_awal' => 7,
            'qty' => 5,
            'stok_akhir' => 12,
            'tanggal_mutasi' => '2026-12-15 11:00:00',
            'keterangan' => 'Koreksi stok opname',
        ]);
        StockMutation::factory()->create([
            'id_item' => $item->id_item,
            'jenis_mutasi' => MutationType::Masuk,
            'no_referensi' => 'OLD-001',
            'stok_awal' => 0,
            'qty' => 1,
            'stok_akhir' => 1,
            'tanggal_mutasi' => '2026-11-20 09:00:00',
        ]);

        $token = $this->tokenFor($admin);
        $base = '/api/v1/reports/stock-mutations?start_date=2026-12-01&end_date=2026-12-31';

        $response = $this->withToken($token)->getJson($base)->assertOk();

        $response->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.summary.jumlah_mutasi', 3)
            ->assertJsonPath('meta.summary.total_masuk', 15)
            ->assertJsonPath('meta.summary.total_keluar', 3)
            ->assertJsonPath('meta.summary.selisih', 12)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.no_referensi', 'ADJ-001')
            ->assertJsonPath('data.0.sumber_tujuan', 'Koreksi stok opname')
            ->assertJsonPath('data.0.petugas', null)
            ->assertJsonPath('data.1.no_referensi', 'TRX-MUT-001')
            ->assertJsonPath('data.1.jenis_mutasi', 'keluar')
            ->assertJsonPath('data.1.sumber_tujuan', 'Siti Aminah')
            ->assertJsonPath('data.1.petugas', $kasir->nama_lengkap)
            ->assertJsonPath('data.2.no_referensi', 'PO-MUT-001')
            ->assertJsonPath('data.2.sumber_tujuan', 'PT Sumber Rejeki')
            ->assertJsonPath('data.2.petugas', $gudang->nama_lengkap);

        $this->withToken($token)->getJson($base.'&jenis_mutasi=masuk')->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total_masuk', 15)
            ->assertJsonPath('meta.summary.total_keluar', 3)
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->getJson($base.'&search=Koreksi')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.no_referensi', 'ADJ-001');

        $this->withToken($token)->getJson($base.'&sort_by=qty&sort_dir=desc')->assertOk()
            ->assertJsonPath('data.0.no_referensi', 'PO-MUT-001')
            ->assertJsonPath('data.1.no_referensi', 'ADJ-001')
            ->assertJsonPath('data.2.no_referensi', 'TRX-MUT-001');

        $this->withToken($token)->getJson('/api/v1/reports/stock-mutations?jenis_mutasi=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_mutasi']);
    }

    public function test_best_sellers_report_aggregates_paid_sales_with_contribution_and_pagination(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $category1 = Category::factory()->create(['nama_kategori' => 'Makanan']);
        $category2 = Category::factory()->create(['nama_kategori' => 'Minuman']);
        $item1 = $this->makeItem([
            'kode_barcode' => 'BEST-001',
            'nama_item' => 'Indomie Goreng',
            'id_kategori' => $category1->id_kategori,
        ]);
        $item2 = $this->makeItem([
            'kode_barcode' => 'BEST-002',
            'nama_item' => 'Aqua 600ml',
            'id_kategori' => $category2->id_kategori,
        ]);

        $this->makeSale([
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'total_bayar' => 30000,
        ], [
            ['id_item' => $item1->id_item, 'qty' => 3, 'harga_jual' => 10000, 'subtotal' => 30000],
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-11 10:00:00',
            'total_bayar' => 20000,
        ], [
            ['id_item' => $item1->id_item, 'qty' => 2, 'harga_jual' => 10000, 'subtotal' => 20000],
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-12 10:00:00',
            'total_bayar' => 100000,
            'status' => SaleStatus::Pending,
        ], [
            ['id_item' => $item1->id_item, 'qty' => 10, 'harga_jual' => 10000, 'subtotal' => 100000],
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-13 10:00:00',
            'total_bayar' => 10000,
        ], [
            ['id_item' => $item2->id_item, 'qty' => 1, 'harga_jual' => 10000, 'subtotal' => 10000],
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-11-15 10:00:00',
            'total_bayar' => 40000,
        ], [
            ['id_item' => $item2->id_item, 'qty' => 4, 'harga_jual' => 10000, 'subtotal' => 40000],
        ]);

        $token = $this->tokenFor($admin);
        $base = '/api/v1/reports/best-sellers?start_date=2026-12-01&end_date=2026-12-31';

        $response = $this->withToken($token)->getJson($base)->assertOk();

        $response->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total_qty_terjual', 6)
            ->assertJsonPath('meta.summary.total_omzet', 60000)
            ->assertJsonPath('meta.summary.jumlah_produk', 2)
            ->assertJsonPath('data.0.peringkat', 1)
            ->assertJsonPath('data.0.id_item', $item1->id_item)
            ->assertJsonPath('data.0.kode_barcode', 'BEST-001')
            ->assertJsonPath('data.0.kategori', 'Makanan')
            ->assertJsonPath('data.0.qty_terjual', 5)
            ->assertJsonPath('data.0.total_omzet', 50000)
            ->assertJsonPath('data.0.kontribusi', 83.33)
            ->assertJsonPath('data.1.peringkat', 2)
            ->assertJsonPath('data.1.id_item', $item2->id_item)
            ->assertJsonPath('data.1.qty_terjual', 1)
            ->assertJsonPath('data.1.total_omzet', 10000)
            ->assertJsonPath('data.1.kontribusi', 16.67);

        $this->withToken($token)->getJson($base.'&id_kategori='.$category2->id_kategori)->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.summary.total_omzet', 10000)
            ->assertJsonPath('data.0.peringkat', 1)
            ->assertJsonPath('data.0.qty_terjual', 1)
            ->assertJsonPath('data.0.kontribusi', 100);

        $this->withToken($token)->getJson($base.'&search=BEST-001')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.kontribusi', 100);

        $this->withToken($token)->getJson($base.'&per_page=1&page=2')->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.peringkat', 2)
            ->assertJsonPath('data.0.id_item', $item2->id_item);

        $this->withToken($token)->getJson($base.'&sort_by=total_omzet&sort_dir=asc')->assertOk()
            ->assertJsonPath('data.0.id_item', $item2->id_item);

        $this->withToken($token)->getJson('/api/v1/reports/best-sellers?sort_by=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_customers_report_lists_customer_transactions_with_summary_and_filters(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $customerA = $this->makeCustomer([
            'kode_customer' => 'MBR-001',
            'nama_customer' => 'Andi Wijaya',
            'tipe_pelanggan' => CustomerType::Member,
            'poin_member' => 45,
        ]);
        $customerB = $this->makeCustomer([
            'kode_customer' => 'UMU-002',
            'nama_customer' => 'Rina Lestari',
            'tipe_pelanggan' => CustomerType::Umum,
        ]);
        $item = $this->makeItem();

        $this->makeSale([
            'no_transaksi' => 'TRX-C-001',
            'id_customer' => $customerA->id_customer,
            'id_user' => $admin->id_user,
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'total_belanja' => 50000,
            'diskon' => 5000,
            'total_bayar' => 45000,
        ], [
            ['id_item' => $item->id_item, 'qty' => 2, 'harga_jual' => 22500, 'subtotal' => 45000],
        ]);
        $this->makeSale([
            'no_transaksi' => 'TRX-C-002',
            'id_customer' => $customerB->id_customer,
            'id_user' => $admin->id_user,
            'tanggal_transaksi' => '2026-12-11 10:00:00',
            'total_belanja' => 20000,
            'total_bayar' => 20000,
        ], [
            ['id_item' => $item->id_item, 'qty' => 1, 'harga_jual' => 20000, 'subtotal' => 20000],
        ]);
        $this->makeSale([
            'no_transaksi' => 'TRX-C-003',
            'id_customer' => null,
            'id_user' => $admin->id_user,
            'tanggal_transaksi' => '2026-12-12 10:00:00',
            'total_belanja' => 15000,
            'total_bayar' => 15000,
        ], [
            ['id_item' => $item->id_item, 'qty' => 1, 'harga_jual' => 15000, 'subtotal' => 15000],
        ]);
        $this->makeSale([
            'no_transaksi' => 'TRX-C-004',
            'id_customer' => $customerA->id_customer,
            'id_user' => $admin->id_user,
            'tanggal_transaksi' => '2026-12-13 10:00:00',
            'total_belanja' => 10000,
            'total_bayar' => 10000,
            'status' => SaleStatus::Pending,
        ]);
        $this->makeSale([
            'no_transaksi' => 'TRX-C-005',
            'id_customer' => $customerA->id_customer,
            'tanggal_transaksi' => '2026-11-10 10:00:00',
            'total_belanja' => 99999,
            'total_bayar' => 99999,
        ]);

        $token = $this->tokenFor($admin);
        $base = '/api/v1/reports/customers?start_date=2026-12-01&end_date=2026-12-31';

        $response = $this->withToken($token)->getJson($base)->assertOk();

        $response->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.summary.total_transaksi', 4)
            ->assertJsonPath('meta.summary.total_belanja', 80000)
            ->assertJsonPath('meta.summary.total_diskon', 5000)
            ->assertJsonPath('meta.summary.jumlah_pelanggan', 2)
            ->assertJsonPath('meta.summary.total_produk', 4)
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.no_transaksi', 'TRX-C-004')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.1.no_transaksi', 'TRX-C-003')
            ->assertJsonPath('data.1.nama_pelanggan', 'Pelanggan Umum')
            ->assertJsonPath('data.1.nama_customer', null)
            ->assertJsonPath('data.1.kode_customer', null)
            ->assertJsonPath('data.1.tipe_pelanggan', 'umum')
            ->assertJsonPath('data.3.no_transaksi', 'TRX-C-001')
            ->assertJsonPath('data.3.kode_customer', 'MBR-001')
            ->assertJsonPath('data.3.nama_pelanggan', 'Andi Wijaya')
            ->assertJsonPath('data.3.tipe_pelanggan', 'member')
            ->assertJsonPath('data.3.poin_member', 45)
            ->assertJsonPath('data.3.jumlah_produk', 2);

        $this->withToken($token)->getJson($base.'&tipe_pelanggan=member')->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total_transaksi', 2)
            ->assertJsonPath('meta.summary.total_belanja', 45000)
            ->assertJsonPath('meta.summary.total_diskon', 5000)
            ->assertJsonPath('meta.summary.jumlah_pelanggan', 1)
            ->assertJsonPath('meta.summary.total_produk', 2);

        $this->withToken($token)->getJson($base.'&id_customer='.$customerA->id_customer)->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->getJson($base.'&status=lunas')->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.summary.total_belanja', 80000);

        $this->withToken($token)->getJson($base.'&search=MBR-001')->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->getJson('/api/v1/reports/customers?tipe_pelanggan=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipe_pelanggan']);
    }

    public function test_promotions_report_aggregates_usage_with_period_overlap_and_filters(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $p1 = $this->makePromotion([
            'kode_promo' => 'PROMO-DEC-1',
            'nama_promo' => 'Promo Akhir Tahun',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => ActiveStatus::Aktif,
        ]);
        $p2 = $this->makePromotion([
            'kode_promo' => 'PROMO-DEC-2',
            'nama_promo' => 'Promo Mingguan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
            'status' => ActiveStatus::Nonaktif,
        ]);
        $this->makePromotion([
            'kode_promo' => 'PROMO-NOV',
            'nama_promo' => 'Promo Bulan Lalu',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-30',
            'status' => ActiveStatus::Aktif,
        ]);

        $this->makeSale([
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'id_promotion' => $p1->id_promotion,
            'diskon' => 5000,
            'total_bayar' => 45000,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-11 10:00:00',
            'id_promotion' => $p1->id_promotion,
            'diskon' => 3000,
            'total_bayar' => 27000,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-12 10:00:00',
            'id_promotion' => $p1->id_promotion,
            'diskon' => 2000,
            'total_bayar' => 13000,
            'status' => SaleStatus::Pending,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-11-15 10:00:00',
            'id_promotion' => $p1->id_promotion,
            'diskon' => 7000,
            'total_bayar' => 63000,
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-13 10:00:00',
            'diskon' => 0,
            'total_bayar' => 10000,
        ]);

        $token = $this->tokenFor($admin);
        $base = '/api/v1/reports/promotions?start_date=2026-12-01&end_date=2026-12-31';

        $response = $this->withToken($token)->getJson($base.'&sort_by=total_penjualan&sort_dir=desc')->assertOk();

        $response->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total_promosi', 2)
            ->assertJsonPath('meta.summary.promosi_aktif', 1)
            ->assertJsonPath('meta.summary.total_transaksi', 2)
            ->assertJsonPath('meta.summary.total_diskon', 8000)
            ->assertJsonPath('meta.summary.total_penjualan', 72000)
            ->assertJsonPath('data.0.kode_promo', 'PROMO-DEC-1')
            ->assertJsonPath('data.0.tanggal_mulai', '2026-12-01')
            ->assertJsonPath('data.0.tanggal_selesai', '2026-12-31')
            ->assertJsonPath('data.0.jumlah_transaksi', 2)
            ->assertJsonPath('data.0.total_diskon', 8000)
            ->assertJsonPath('data.0.total_penjualan', 72000)
            ->assertJsonPath('data.1.kode_promo', 'PROMO-DEC-2')
            ->assertJsonPath('data.1.jumlah_transaksi', 0)
            ->assertJsonPath('data.1.total_diskon', 0)
            ->assertJsonPath('data.1.total_penjualan', 0);

        $this->withToken($token)->getJson($base.'&status=nonaktif')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.summary.total_promosi', 1)
            ->assertJsonPath('meta.summary.promosi_aktif', 0)
            ->assertJsonPath('meta.summary.total_transaksi', 0)
            ->assertJsonPath('data.0.kode_promo', 'PROMO-DEC-2');

        $this->withToken($token)->getJson($base.'&search=PROMO-DEC-1')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.kode_promo', 'PROMO-DEC-1');

        $this->withToken($token)->getJson('/api/v1/reports/promotions')->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.summary.total_promosi', 3)
            ->assertJsonPath('meta.summary.promosi_aktif', 2)
            ->assertJsonPath('meta.summary.total_transaksi', 3)
            ->assertJsonPath('meta.summary.total_diskon', 15000)
            ->assertJsonPath('meta.summary.total_penjualan', 135000);

        $this->withToken($token)->getJson('/api/v1/reports/promotions?sort_by=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_overview_report_returns_summary_trend_groups_and_top_products(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 12:00:00'));

        $admin = $this->createUser(UserRole::Admin);
        $item1 = $this->makeItem([
            'kode_barcode' => 'OV-001',
            'nama_item' => 'Kopi Sachet',
            'stok_sekarang' => 10,
            'harga_beli' => 1000,
        ]);
        $item2 = $this->makeItem([
            'kode_barcode' => 'OV-002',
            'nama_item' => 'Susu UHT',
            'stok_sekarang' => 5,
            'harga_beli' => 2000,
        ]);

        $this->makeSale([
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'total_bayar' => 50000,
        ], [
            ['id_item' => $item1->id_item, 'qty' => 2, 'harga_jual' => 25000, 'subtotal' => 50000],
        ]);
        $this->makeSale([
            'tanggal_transaksi' => '2026-12-20 10:00:00',
            'total_bayar' => 30000,
        ], [
            ['id_item' => $item2->id_item, 'qty' => 1, 'harga_jual' => 30000, 'subtotal' => 30000],
        ]);
        $this->makeOrder([
            'tanggal_order' => '2026-12-05 10:00:00',
            'total_order' => 20000,
            'status' => OrderStatus::Selesai,
        ]);
        $this->makeOrder([
            'tanggal_order' => '2026-12-06 10:00:00',
            'total_order' => 15000,
            'status' => OrderStatus::Pending,
        ]);

        $token = $this->tokenFor($admin);
        $base = '/api/v1/reports/overview?start_date=2026-12-01&end_date=2026-12-31';

        $response = $this->withToken($token)->getJson($base.'&group_by=day')->assertOk();

        $response->assertJsonPath('message', 'Ringkasan laporan berhasil diambil.')
            ->assertJsonPath('data.period.start_date', '2026-12-01')
            ->assertJsonPath('data.period.end_date', '2026-12-31')
            ->assertJsonPath('data.period.group_by', 'day')
            ->assertJsonPath('data.summary.total_penjualan', 80000)
            ->assertJsonPath('data.summary.total_pembelian', 20000)
            ->assertJsonPath('data.summary.total_stok', 15)
            ->assertJsonPath('data.summary.total_transaksi', 2)
            ->assertJsonPath('data.summary.total_produk', 2)
            ->assertJsonPath('data.summary.nilai_persediaan', 20000)
            ->assertJsonPath('data.summary.po_aktif', 1)
            ->assertJsonCount(31, 'data.trend')
            ->assertJsonPath('data.trend.0.key', '2026-12-01')
            ->assertJsonPath('data.trend.4.key', '2026-12-05')
            ->assertJsonPath('data.trend.4.pembelian', 20000)
            ->assertJsonPath('data.trend.9.key', '2026-12-10')
            ->assertJsonPath('data.trend.9.penjualan', 50000)
            ->assertJsonPath('data.trend.19.key', '2026-12-20')
            ->assertJsonPath('data.trend.19.penjualan', 30000)
            ->assertJsonCount(2, 'data.top_products')
            ->assertJsonPath('data.top_products.0.peringkat', 1)
            ->assertJsonPath('data.top_products.0.id_item', $item1->id_item)
            ->assertJsonPath('data.top_products.0.qty_terjual', 2)
            ->assertJsonPath('data.top_products.0.total_omzet', 50000)
            ->assertJsonPath('data.top_products.0.kontribusi', 62.5)
            ->assertJsonPath('data.top_products.1.peringkat', 2)
            ->assertJsonPath('data.top_products.1.id_item', $item2->id_item)
            ->assertJsonPath('data.top_products.1.kontribusi', 37.5);

        $this->withToken($token)
            ->getJson('/api/v1/reports/overview?start_date=2026-10-01&end_date=2026-12-31&group_by=month')
            ->assertOk()
            ->assertJsonCount(3, 'data.trend')
            ->assertJsonPath('data.trend.0.key', '2026-10')
            ->assertJsonPath('data.trend.1.key', '2026-11')
            ->assertJsonPath('data.trend.2.key', '2026-12')
            ->assertJsonPath('data.trend.2.penjualan', 80000)
            ->assertJsonPath('data.trend.2.pembelian', 20000);

        $this->withToken($token)
            ->getJson($base.'&group_by=week')
            ->assertOk()
            ->assertJsonCount(5, 'data.trend')
            ->assertJsonPath('data.trend.0.key', '2026-11-30')
            ->assertJsonPath('data.trend.0.pembelian', 20000)
            ->assertJsonPath('data.trend.1.key', '2026-12-07')
            ->assertJsonPath('data.trend.1.penjualan', 50000)
            ->assertJsonPath('data.trend.2.key', '2026-12-14')
            ->assertJsonPath('data.trend.2.penjualan', 30000);

        $this->withToken($token)->getJson('/api/v1/reports/overview')->assertOk()
            ->assertJsonPath('data.period.start_date', '2026-12-01')
            ->assertJsonPath('data.period.end_date', '2026-12-31')
            ->assertJsonPath('data.period.group_by', 'day');

        $this->withToken($token)
            ->getJson($base.'&group_by=year')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['group_by']);

        $this->withToken($token)
            ->getJson('/api/v1/reports/overview?start_date=2024-01-01&end_date=2026-12-31')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);

        $this->travelBack();
    }
}
