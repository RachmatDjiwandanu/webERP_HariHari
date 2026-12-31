<?php

namespace App\Modules\Reporting\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DashboardSummaryQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function handle(array $filters): array
    {
        [$start, $end] = ReportQuerySupport::dateBounds($filters, true);
        $trendPeriod = (string) ($filters['trend_period'] ?? '7d');

        if (! in_array($trendPeriod, ['7d', '30d', '12m'], true)) {
            $trendPeriod = '7d';
        }

        return [
            'period' => [
                'start_date' => $start,
                'end_date' => $end,
            ],
            'trend_period' => $trendPeriod,
            'kpi' => $this->kpi($start, $end),
            'trend' => $this->trend($trendPeriod),
            'stok_minimum' => $this->lowStockItems(),
            'aktivitas_terkini' => $this->recentActivities(),
        ];
    }

    /**
     * @return array<string, array<string, int|float>>
     */
    private function kpi(string $start, string $end): array
    {
        $salesNow = (float) DB::table('sales')
            ->where('status', 'lunas')
            ->whereDate('tanggal_transaksi', '>=', $start)
            ->whereDate('tanggal_transaksi', '<=', $end)
            ->sum('total_bayar');

        $salesTransactions = (int) DB::table('sales')
            ->where('status', 'lunas')
            ->whereDate('tanggal_transaksi', '>=', $start)
            ->whereDate('tanggal_transaksi', '<=', $end)
            ->count();

        $startDate = CarbonImmutable::parse($start);
        $endDate = CarbonImmutable::parse($end);
        $spanDays = $startDate->diffInDays($endDate);
        $previousEnd = $startDate->subDay();
        $previousStart = $previousEnd->subDays($spanDays);

        $salesPrevious = (float) DB::table('sales')
            ->where('status', 'lunas')
            ->whereDate('tanggal_transaksi', '>=', $previousStart->toDateString())
            ->whereDate('tanggal_transaksi', '<=', $previousEnd->toDateString())
            ->sum('total_bayar');

        $growthPercent = 0.0;
        if ($salesPrevious > 0) {
            $growthPercent = round((($salesNow - $salesPrevious) / $salesPrevious) * 100, 1);
        } elseif ($salesNow > 0) {
            $growthPercent = 100.0;
        }

        $purchasesRow = DB::table('orders')
            ->whereDate('tanggal_order', '>=', $start)
            ->whereDate('tanggal_order', '<=', $end)
            ->selectRaw(
                "COUNT(*) as jumlah_po,
                COALESCE(SUM(CASE WHEN status = 'selesai' THEN total_order ELSE 0 END), 0) as total,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as po_aktif"
            )
            ->first();

        $stockRow = DB::table('items')
            ->selectRaw(
                'COUNT(*) as total_produk,
                COALESCE(SUM(stok_sekarang), 0) as total_unit,
                COALESCE(SUM(stok_sekarang * harga_beli), 0) as nilai_persediaan'
            )
            ->first();

        $lowStockRow = DB::table('items')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN stok_sekarang <= 0 THEN 1 ELSE 0 END), 0) as habis,
                COALESCE(SUM(CASE WHEN stok_sekarang > 0 AND stok_sekarang * 2 <= stok_minimum THEN 1 ELSE 0 END), 0) as kritis,
                COALESCE(SUM(CASE WHEN stok_sekarang > 0 AND stok_sekarang * 2 > stok_minimum AND stok_sekarang <= stok_minimum THEN 1 ELSE 0 END), 0) as menipis'
            )
            ->first();

        $habis = (int) ($lowStockRow->habis ?? 0);
        $kritis = (int) ($lowStockRow->kritis ?? 0);
        $menipis = (int) ($lowStockRow->menipis ?? 0);

        return [
            'penjualan' => [
                'total' => $salesNow,
                'jumlah_transaksi' => $salesTransactions,
                'pertumbuhan_persen' => $growthPercent,
            ],
            'pembelian' => [
                'total' => (float) ($purchasesRow->total ?? 0),
                'jumlah_po' => (int) ($purchasesRow->jumlah_po ?? 0),
                'po_aktif' => (int) ($purchasesRow->po_aktif ?? 0),
            ],
            'stok' => [
                'total_unit' => (int) ($stockRow->total_unit ?? 0),
                'total_produk' => (int) ($stockRow->total_produk ?? 0),
                'nilai_persediaan' => (float) ($stockRow->nilai_persediaan ?? 0),
            ],
            'stok_minimum' => [
                'total' => $habis + $kritis + $menipis,
                'kritis' => $habis + $kritis,
                'menipis' => $menipis,
                'habis' => $habis,
            ],
        ];
    }

    /**
     * @return list<array{key: string, label: string, penjualan: float, pembelian: float}>
     */
    private function trend(string $period): array
    {
        $today = CarbonImmutable::now()->startOfDay();

        if ($period === '12m') {
            $rangeStart = $today->startOfMonth()->subMonths(11);
            $rangeEnd = $today;
        } elseif ($period === '30d') {
            $rangeStart = $today->subDays(29);
            $rangeEnd = $today;
        } else {
            $rangeStart = $today->subDays(6);
            $rangeEnd = $today;
        }

        $salesByDate = DB::table('sales')
            ->where('status', 'lunas')
            ->whereDate('tanggal_transaksi', '>=', $rangeStart->toDateString())
            ->whereDate('tanggal_transaksi', '<=', $rangeEnd->toDateString())
            ->selectRaw('DATE(tanggal_transaksi) as bucket, SUM(total_bayar) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $purchasesByDate = DB::table('orders')
            ->where('status', 'selesai')
            ->whereDate('tanggal_order', '>=', $rangeStart->toDateString())
            ->whereDate('tanggal_order', '<=', $rangeEnd->toDateString())
            ->selectRaw('DATE(tanggal_order) as bucket, SUM(total_order) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $salesBuckets = [];
        foreach ($salesByDate as $date => $total) {
            $bucketKey = $this->bucketKey((string) $date, $period);
            $salesBuckets[$bucketKey] = ($salesBuckets[$bucketKey] ?? 0.0) + (float) $total;
        }

        $purchaseBuckets = [];
        foreach ($purchasesByDate as $date => $total) {
            $bucketKey = $this->bucketKey((string) $date, $period);
            $purchaseBuckets[$bucketKey] = ($purchaseBuckets[$bucketKey] ?? 0.0) + (float) $total;
        }

        $points = [];

        if ($period === '12m') {
            $cursor = $rangeStart->startOfMonth();

            while ($cursor->lte($rangeEnd)) {
                $key = $cursor->format('Y-m');
                $points[] = [
                    'key' => $key,
                    'label' => ReportQuerySupport::monthLabel($cursor),
                    'penjualan' => (float) ($salesBuckets[$key] ?? 0),
                    'pembelian' => (float) ($purchaseBuckets[$key] ?? 0),
                ];
                $cursor = $cursor->addMonth();
            }

            return $points;
        }

        $cursor = $rangeStart;

        while ($cursor->lte($rangeEnd)) {
            $key = $cursor->toDateString();
            $points[] = [
                'key' => $key,
                'label' => ReportQuerySupport::dayLabel($cursor),
                'penjualan' => (float) ($salesBuckets[$key] ?? 0),
                'pembelian' => (float) ($purchaseBuckets[$key] ?? 0),
            ];
            $cursor = $cursor->addDay();
        }

        return $points;
    }

    private function bucketKey(string $date, string $period): string
    {
        $parsed = CarbonImmutable::parse($date);

        return $period === '12m' ? $parsed->format('Y-m') : $parsed->toDateString();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lowStockItems(): array
    {
        $rows = DB::table('items')
            ->leftJoin('categories', 'categories.id_kategori', '=', 'items.id_kategori')
            ->whereColumn('items.stok_sekarang', '<=', 'items.stok_minimum')
            ->orderBy('items.stok_sekarang')
            ->orderBy('items.nama_item')
            ->limit(8)
            ->select([
                'items.id_item',
                'items.kode_barcode',
                'items.nama_item',
                'items.satuan',
                'items.stok_sekarang',
                'items.stok_minimum',
                'items.harga_beli',
                'categories.nama_kategori',
            ])
            ->get();

        return $rows->map(static function (object $row): array {
            $stock = (int) $row->stok_sekarang;
            $minimum = (int) $row->stok_minimum;
            $isCritical = $stock <= 0 || ($minimum > 0 && $stock * 2 <= $minimum);

            return [
                'id_item' => (int) $row->id_item,
                'kode_barcode' => (string) $row->kode_barcode,
                'nama_item' => (string) $row->nama_item,
                'kategori' => $row->nama_kategori !== null ? (string) $row->nama_kategori : null,
                'satuan' => (string) $row->satuan,
                'stok_sekarang' => $stock,
                'stok_minimum' => $minimum,
                'is_habis' => $stock <= 0,
                'status' => $isCritical ? 'kritis' : 'menipis',
            ];
        })->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentActivities(): array
    {
        $sales = DB::table('sales')
            ->leftJoin('customers', 'customers.id_customer', '=', 'sales.id_customer')
            ->orderByDesc('sales.tanggal_transaksi')
            ->orderByDesc('sales.id_sale')
            ->limit(10)
            ->select([
                'sales.no_transaksi',
                'sales.tanggal_transaksi',
                'sales.total_bayar',
                'sales.status',
                'customers.nama_customer',
            ])
            ->get();

        $orders = DB::table('orders')
            ->leftJoin('suppliers', 'suppliers.id_supplier', '=', 'orders.id_supplier')
            ->orderByDesc('orders.tanggal_order')
            ->orderByDesc('orders.id_order')
            ->limit(10)
            ->select([
                'orders.no_order',
                'orders.tanggal_order',
                'orders.total_order',
                'orders.status',
                'suppliers.nama_supplier',
            ])
            ->get();

        $activities = [];

        foreach ($sales as $row) {
            $activities[] = [
                'jenis' => 'penjualan',
                'waktu' => ReportQuerySupport::isoDateTime($row->tanggal_transaksi),
                'no_referensi' => (string) $row->no_transaksi,
                'pihak' => $row->nama_customer !== null ? (string) $row->nama_customer : 'Pelanggan Umum',
                'nilai' => (float) $row->total_bayar,
                'status' => (string) $row->status,
                '_sort' => strtotime((string) $row->tanggal_transaksi) ?: 0,
            ];
        }

        foreach ($orders as $row) {
            $activities[] = [
                'jenis' => 'pembelian',
                'waktu' => ReportQuerySupport::isoDateTime($row->tanggal_order),
                'no_referensi' => (string) $row->no_order,
                'pihak' => $row->nama_supplier !== null ? (string) $row->nama_supplier : 'Supplier',
                'nilai' => (float) $row->total_order,
                'status' => (string) $row->status,
                '_sort' => strtotime((string) $row->tanggal_order) ?: 0,
            ];
        }

        usort($activities, static fn (array $a, array $b): int => $b['_sort'] <=> $a['_sort']);

        return array_map(static function (array $activity): array {
            unset($activity['_sort']);

            return $activity;
        }, array_slice($activities, 0, 10));
    }
}
