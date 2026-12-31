<?php

namespace App\Modules\Reporting\Exports;

use App\Modules\Reporting\Queries\BestSellerReportQuery;
use App\Modules\Reporting\Queries\CustomerReportQuery;
use App\Modules\Reporting\Queries\InventoryReportQuery;
use App\Modules\Reporting\Queries\PromotionReportQuery;
use App\Modules\Reporting\Queries\PurchaseReportQuery;
use App\Modules\Reporting\Queries\SalesReportQuery;
use App\Modules\Reporting\Queries\StockMutationReportQuery;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExporter
{
    public function __construct(
        private readonly SalesReportQuery $salesQuery,
        private readonly PurchaseReportQuery $purchaseQuery,
        private readonly InventoryReportQuery $inventoryQuery,
        private readonly StockMutationReportQuery $stockMutationQuery,
        private readonly BestSellerReportQuery $bestSellerQuery,
        private readonly CustomerReportQuery $customerQuery,
        private readonly PromotionReportQuery $promotionQuery,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function export(string $jenis, array $filters): StreamedResponse
    {
        [$headers, $rows] = match ($jenis) {
            'sales' => $this->sales($filters),
            'purchases' => $this->purchases($filters),
            'inventory' => $this->inventory($filters),
            'stock-mutations' => $this->stockMutations($filters),
            'best-sellers' => $this->bestSellers($filters),
            'customers' => $this->customers($filters),
            'promotions' => $this->promotions($filters),
            default => abort(404, 'Jenis laporan tidak ditemukan.'),
        };

        $filename = sprintf('laporan-%s-%s.csv', $jenis, CarbonImmutable::now()->toDateString());

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($handle, array_map(self::sanitizeCell(...), $row), ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function sales(array $filters): array
    {
        $rows = array_map(static fn (array $row): array => [
            self::dateTime($row['tanggal_transaksi']),
            $row['no_transaksi'],
            $row['nama_kasir'] ?? '-',
            $row['nama_customer'] ?? 'Pelanggan Umum',
            $row['jumlah_produk'],
            $row['total_belanja'],
            $row['diskon'],
            $row['total_bayar'],
            $row['metode_pembayaran'],
            $row['status'],
        ], $this->salesQuery->rowsForExport($filters));

        return [[
            'Tanggal Transaksi', 'Nomor Transaksi', 'Nama Kasir', 'Pelanggan', 'Jumlah Produk',
            'Total Belanja', 'Diskon', 'Total Bayar', 'Metode Pembayaran', 'Status',
        ], $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function purchases(array $filters): array
    {
        $rows = array_map(static fn (array $row): array => [
            self::dateTime($row['tanggal_order']),
            $row['no_order'],
            $row['nama_supplier'] ?? '-',
            $row['jumlah_produk'],
            $row['total_order'],
            $row['status'],
            $row['tanggal_penerimaan'] !== null ? self::dateTime($row['tanggal_penerimaan']) : '-',
            $row['nama_petugas'] ?? '-',
            $row['keterangan'] ?? '',
        ], $this->purchaseQuery->rowsForExport($filters));

        return [[
            'Tanggal Pembelian', 'Nomor PO', 'Supplier', 'Jumlah Produk', 'Total Pembelian',
            'Status Pesanan', 'Tanggal Penerimaan', 'Petugas', 'Keterangan',
        ], $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function inventory(array $filters): array
    {
        $rows = array_map(static fn (array $row): array => [
            $row['kode_barcode'],
            $row['nama_item'],
            $row['kategori'] ?? '-',
            $row['satuan'],
            $row['stok_sekarang'],
            $row['stok_minimum'],
            $row['harga_beli'],
            $row['harga_jual'],
            $row['nilai_persediaan'],
            $row['status_stok'],
        ], $this->inventoryQuery->rowsForExport($filters));

        return [[
            'Kode SKU', 'Nama Produk', 'Kategori', 'Satuan', 'Stok Saat Ini', 'Stok Minimum',
            'Harga Beli', 'Harga Jual', 'Nilai Persediaan', 'Status Stok',
        ], $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function stockMutations(array $filters): array
    {
        $rows = array_map(static fn (array $row): array => [
            self::dateTime($row['tanggal_mutasi']),
            $row['no_referensi'],
            $row['kode_barcode'],
            $row['nama_item'],
            $row['jenis_mutasi'],
            $row['qty'],
            $row['stok_awal'],
            $row['stok_akhir'],
            $row['sumber_tujuan'],
            $row['petugas'] ?? '-',
            $row['keterangan'] ?? '',
        ], $this->stockMutationQuery->rowsForExport($filters));

        return [[
            'Tanggal', 'Nomor Referensi', 'Kode SKU', 'Nama Produk', 'Jenis Mutasi', 'Jumlah',
            'Stok Awal', 'Stok Akhir', 'Sumber / Tujuan', 'Petugas', 'Keterangan',
        ], $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function bestSellers(array $filters): array
    {
        $rows = array_map(static fn (array $row): array => [
            $row['peringkat'],
            $row['kode_barcode'],
            $row['nama_item'],
            $row['kategori'] ?? '-',
            $row['satuan'],
            $row['qty_terjual'],
            $row['total_omzet'],
            $row['kontribusi'],
        ], $this->bestSellerQuery->rowsForExport($filters));

        return [[
            'Peringkat', 'Kode SKU', 'Nama Produk', 'Kategori', 'Satuan', 'Jumlah Terjual',
            'Total Omzet', 'Kontribusi (%)',
        ], $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function customers(array $filters): array
    {
        $rows = array_map(static fn (array $row): array => [
            self::dateTime($row['tanggal_transaksi']),
            $row['no_transaksi'],
            $row['kode_customer'] ?? '-',
            $row['nama_pelanggan'],
            $row['tipe_pelanggan'],
            $row['jumlah_produk'],
            $row['total_belanja'],
            $row['diskon'],
            $row['total_bayar'],
            $row['metode_pembayaran'],
            $row['nama_kasir'] ?? '-',
            $row['status'],
        ], $this->customerQuery->rowsForExport($filters));

        return [[
            'Tanggal Transaksi', 'Nomor Transaksi', 'Kode Pelanggan', 'Nama Pelanggan',
            'Tipe Pelanggan', 'Jumlah Produk', 'Total Belanja', 'Diskon', 'Total Bayar',
            'Metode Pembayaran', 'Kasir', 'Status',
        ], $rows];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function promotions(array $filters): array
    {
        $rows = array_map(static fn (array $row): array => [
            $row['kode_promo'],
            $row['nama_promo'],
            $row['tipe_diskon'],
            $row['nilai_diskon'],
            $row['min_belanja'],
            $row['target_pelanggan'],
            $row['tanggal_mulai'] ?? '-',
            $row['tanggal_selesai'] ?? '-',
            $row['status'],
            $row['jumlah_transaksi'],
            $row['total_diskon'],
            $row['total_penjualan'],
        ], $this->promotionQuery->rowsForExport($filters));

        return [[
            'Kode Promo', 'Nama Promo', 'Tipe Diskon', 'Nilai Diskon', 'Min. Belanja',
            'Target Pelanggan', 'Tanggal Mulai', 'Tanggal Selesai', 'Status', 'Jumlah Transaksi',
            'Total Diskon', 'Total Penjualan',
        ], $rows];
    }

    private static function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            $formatted = number_format($value, 2, '.', '');

            return rtrim(rtrim($formatted, '0'), '.');
        }

        $text = (string) $value;

        if (preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }

    private static function dateTime(?string $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return CarbonImmutable::parse($value)->format('Y-m-d H:i');
    }
}
