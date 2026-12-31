<?php

namespace Tests\Feature\Modules\Reporting\Http\Controllers;

use App\Modules\Inventory\Models\Category;
use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\CustomerType;
use App\Shared\Enums\MutationType;
use App\Shared\Enums\OrderStatus;
use App\Shared\Enums\PaymentMethod;
use App\Shared\Enums\SaleStatus;
use App\Shared\Enums\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Modules\Reporting\Concerns\CreatesReportingData;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use CreatesReportingData;
    use LazilyRefreshDatabase;

    /**
     * @return list<string>
     */
    private function csvLines(TestResponse $response): array
    {
        return $this->linesFromCsv($response->streamedContent());
    }

    /**
     * @return list<string>
     */
    private function linesFromCsv(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        return array_values(array_filter(
            preg_split('/\r\n|\n|\r/', trim($content)) ?: [],
            static fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * @return list<list<string|null>>
     */
    private function csvRows(string $content): array
    {
        return array_map(
            static fn (string $line): array => str_getcsv($line, ',', '"', ''),
            $this->linesFromCsv($content),
        );
    }

    public function test_all_report_types_export_csv_with_expected_filename(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 12:00:00'));

        $admin = $this->createUser(UserRole::Admin);
        $token = $this->tokenFor($admin);

        foreach (['sales', 'purchases', 'inventory', 'stock-mutations', 'best-sellers', 'customers', 'promotions'] as $jenis) {
            $response = $this->withToken($token)->get('/api/v1/reports/'.$jenis.'/export');

            $response->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8')
                ->assertDownload('laporan-'.$jenis.'-2026-12-31.csv');
        }

        $this->travelBack();
    }

    public function test_sales_export_streams_utf8_bom_headers_filtered_rows_and_guards_formula_injection(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 12:00:00'));

        $admin = $this->createUser(UserRole::Admin);
        $kasir = $this->createUser(UserRole::Kasir);
        $customer = $this->makeCustomer([
            'nama_customer' => '=HYPERLINK("http://evil.test")',
        ]);
        $item = $this->makeItem();

        $this->makeSale([
            'no_transaksi' => 'TRX-EXP-001',
            'id_customer' => $customer->id_customer,
            'id_user' => $kasir->id_user,
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'total_belanja' => 50000,
            'diskon' => 5000,
            'total_bayar' => 45000,
            'metode_pembayaran' => PaymentMethod::Tunai,
            'status' => SaleStatus::Lunas,
        ], [
            ['id_item' => $item->id_item, 'qty' => 2, 'harga_jual' => 25000, 'subtotal' => 50000],
        ]);

        $this->makeSale([
            'no_transaksi' => 'TRX-EXP-002',
            'id_customer' => $customer->id_customer,
            'id_user' => $kasir->id_user,
            'tanggal_transaksi' => '2026-12-12 10:00:00',
            'total_belanja' => 25000,
            'total_bayar' => 25000,
            'metode_pembayaran' => PaymentMethod::Qris,
            'status' => SaleStatus::Pending,
        ]);

        $token = $this->tokenFor($admin);

        $response = $this->withToken($token)
            ->get('/api/v1/reports/sales/export?start_date=2026-12-01&end_date=2026-12-31');

        $response->assertOk()
            ->assertDownload('laporan-sales-2026-12-31.csv');

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $rows = $this->csvRows($content);

        $this->assertSame([
            'Tanggal Transaksi', 'Nomor Transaksi', 'Nama Kasir', 'Pelanggan', 'Jumlah Produk',
            'Total Belanja', 'Diskon', 'Total Bayar', 'Metode Pembayaran', 'Status',
        ], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame('2026-12-12 10:00', $rows[1][0]);
        $this->assertSame('TRX-EXP-002', $rows[1][1]);
        $this->assertSame('2026-12-10 10:00', $rows[2][0]);
        $this->assertSame('TRX-EXP-001', $rows[2][1]);
        $this->assertSame($kasir->nama_lengkap, $rows[2][2]);
        $this->assertSame("'=HYPERLINK(\"http://evil.test\")", $rows[2][3]);
        $this->assertSame('2', $rows[2][4]);
        $this->assertSame('45000', $rows[2][7]);
        $this->assertSame('tunai', $rows[2][8]);
        $this->assertSame('lunas', $rows[2][9]);

        $pendingRows = $this->csvRows($this->withToken($token)
            ->get('/api/v1/reports/sales/export?start_date=2026-12-01&end_date=2026-12-31&status=pending')
            ->streamedContent());
        $this->assertCount(2, $pendingRows);
        $this->assertSame('TRX-EXP-002', $pendingRows[1][1]);

        $this->withToken($token)
            ->getJson('/api/v1/reports/sales/export?status=unknown&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->travelBack();
    }

    public function test_purchases_inventory_and_promotions_exports_apply_report_filters(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 12:00:00'));

        $admin = $this->createUser(UserRole::Admin);
        $supplier = $this->makeSupplier(['nama_supplier' => 'PT Ekspor Jaya']);
        $category = Category::factory()->create(['nama_kategori' => 'Ekspor']);
        $item = $this->makeItem([
            'kode_barcode' => 'EXP-001',
            'nama_item' => 'Produk Ekspor',
            'id_kategori' => $category->id_kategori,
            'stok_sekarang' => 0,
            'stok_minimum' => 5,
            'harga_beli' => 1000,
            'harga_jual' => 1500,
        ]);
        $order = $this->makeOrder([
            'no_order' => 'PO-EXP-001',
            'id_supplier' => $supplier->id_supplier,
            'id_user' => $admin->id_user,
            'tanggal_order' => '2026-12-05 10:00:00',
            'total_order' => 30000,
            'status' => OrderStatus::Selesai,
            'keterangan' => 'Pesanan ekspor',
        ]);
        StockMutation::factory()->create([
            'id_item' => $item->id_item,
            'jenis_mutasi' => MutationType::Masuk,
            'no_referensi' => $order->no_order,
            'stok_awal' => 0,
            'qty' => 30,
            'stok_akhir' => 30,
            'tanggal_mutasi' => '2026-12-06 09:00:00',
        ]);
        $promo = $this->makePromotion([
            'kode_promo' => 'EXP-PROMO',
            'nama_promo' => 'Promo Ekspor',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
        $customer = $this->makeCustomer([
            'nama_customer' => 'Pelanggan Ekspor',
            'tipe_pelanggan' => CustomerType::Member,
        ]);
        $this->makeSale([
            'no_transaksi' => 'TRX-EXP-010',
            'id_customer' => $customer->id_customer,
            'id_promotion' => $promo->id_promotion,
            'tanggal_transaksi' => '2026-12-10 10:00:00',
            'total_belanja' => 20000,
            'diskon' => 2000,
            'total_bayar' => 18000,
        ], [
            ['id_item' => $item->id_item, 'qty' => 2, 'harga_jual' => 10000, 'subtotal' => 20000],
        ]);

        $token = $this->tokenFor($admin);

        $purchaseRows = $this->csvRows($this->withToken($token)
            ->get('/api/v1/reports/purchases/export?start_date=2026-12-01&end_date=2026-12-31')
            ->streamedContent());
        $this->assertSame(
            ['Tanggal Pembelian', 'Nomor PO', 'Supplier', 'Jumlah Produk', 'Total Pembelian', 'Status Pesanan', 'Tanggal Penerimaan', 'Petugas', 'Keterangan'],
            $purchaseRows[0],
        );
        $this->assertSame('PO-EXP-001', $purchaseRows[1][1]);
        $this->assertSame('2026-12-06 09:00', $purchaseRows[1][6]);

        $inventoryRows = $this->csvRows($this->withToken($token)
            ->get('/api/v1/reports/inventory/export?status_stok=habis')
            ->streamedContent());
        $this->assertSame(
            ['Kode SKU', 'Nama Produk', 'Kategori', 'Satuan', 'Stok Saat Ini', 'Stok Minimum', 'Harga Beli', 'Harga Jual', 'Nilai Persediaan', 'Status Stok'],
            $inventoryRows[0],
        );
        $this->assertSame('EXP-001', $inventoryRows[1][0]);
        $this->assertSame('habis', $inventoryRows[1][9]);

        $promotionRows = $this->csvRows($this->withToken($token)
            ->get('/api/v1/reports/promotions/export?start_date=2026-12-01&end_date=2026-12-31')
            ->streamedContent());
        $this->assertSame(
            ['Kode Promo', 'Nama Promo', 'Tipe Diskon', 'Nilai Diskon', 'Min. Belanja', 'Target Pelanggan', 'Tanggal Mulai', 'Tanggal Selesai', 'Status', 'Jumlah Transaksi', 'Total Diskon', 'Total Penjualan'],
            $promotionRows[0],
        );
        $this->assertSame('EXP-PROMO', $promotionRows[1][0]);
        $this->assertSame('18000', $promotionRows[1][11]);

        $customerRows = $this->csvRows($this->withToken($token)
            ->get('/api/v1/reports/customers/export?start_date=2026-12-01&end_date=2026-12-31')
            ->streamedContent());
        $this->assertSame(
            ['Tanggal Transaksi', 'Nomor Transaksi', 'Kode Pelanggan', 'Nama Pelanggan', 'Tipe Pelanggan', 'Jumlah Produk', 'Total Belanja', 'Diskon', 'Total Bayar', 'Metode Pembayaran', 'Kasir', 'Status'],
            $customerRows[0],
        );
        $this->assertSame('Pelanggan Ekspor', $customerRows[1][3]);

        $bestSellerRows = $this->csvRows($this->withToken($token)
            ->get('/api/v1/reports/best-sellers/export?start_date=2026-12-01&end_date=2026-12-31')
            ->streamedContent());
        $this->assertSame(
            ['Peringkat', 'Kode SKU', 'Nama Produk', 'Kategori', 'Satuan', 'Jumlah Terjual', 'Total Omzet', 'Kontribusi (%)'],
            $bestSellerRows[0],
        );
        $this->assertSame('EXP-001', $bestSellerRows[1][1]);

        $mutationRows = $this->csvRows($this->withToken($token)
            ->get('/api/v1/reports/stock-mutations/export?start_date=2026-12-01&end_date=2026-12-31')
            ->streamedContent());
        $this->assertSame(
            ['Tanggal', 'Nomor Referensi', 'Kode SKU', 'Nama Produk', 'Jenis Mutasi', 'Jumlah', 'Stok Awal', 'Stok Akhir', 'Sumber / Tujuan', 'Petugas', 'Keterangan'],
            $mutationRows[0],
        );
        $this->assertSame('PO-EXP-001', $mutationRows[1][1]);

        $this->withToken($token)
            ->getJson('/api/v1/reports/inventory/export?status_stok=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status_stok']);

        $this->travelBack();
    }

    public function test_export_is_rate_limited_to_sixty_requests_per_minute_per_user(): void
    {
        $gudang = $this->createUser(UserRole::StaffGudang);
        $token = $this->tokenFor($gudang);

        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->withToken($token)
                ->get('/api/v1/reports/inventory/export')
                ->assertOk();
        }

        $this->withToken($token)
            ->getJson('/api/v1/reports/inventory/export')
            ->assertStatus(429)
            ->assertJsonPath('message', 'Batas ekspor laporan tercapai. Silakan coba lagi dalam beberapa saat.');

        $otherGudang = $this->createUser(UserRole::StaffGudang);
        $otherToken = $this->tokenFor($otherGudang);
        $this->app['auth']->forgetGuards();

        $this->withToken($otherToken)
            ->get('/api/v1/reports/inventory/export')
            ->assertOk();
    }
}
