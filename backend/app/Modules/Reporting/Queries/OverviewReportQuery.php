<?php

namespace App\Modules\Reporting\Queries;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OverviewReportQuery
{
    public function __construct(private readonly BestSellerReportQuery $bestSellerQuery) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function handle(array $filters): array
    {
        [$start, $end] = ReportQuerySupport::dateBounds($filters, true);
        $groupBy = (string) ($filters['group_by'] ?? 'day');

        if (! in_array($groupBy, ['day', 'week', 'month'], true)) {
            $groupBy = 'day';
        }

        $summary = $this->summary($start, $end);

        return [
            'period' => [
                'start_date' => $start,
                'end_date' => $end,
                'group_by' => $groupBy,
            ],
            'summary' => $summary,
            'trend' => $this->trend($start, $end, $groupBy),
            'top_products' => $this->bestSellerQuery->top([
                'start_date' => $start,
                'end_date' => $end,
                'sort_by' => 'qty_terjual',
                'sort_dir' => 'desc',
            ], 5),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    private function summary(string $start, string $end): array
    {
        $sales = DB::table('sales')
            ->where('status', 'lunas')
            ->whereDate('tanggal_transaksi', '>=', $start)
            ->whereDate('tanggal_transaksi', '<=', $end)
            ->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(total_bayar), 0) as total_penjualan')
            ->first();

        $totalPembelian = (float) DB::table('orders')
            ->where('status', 'selesai')
            ->whereDate('tanggal_order', '>=', $start)
            ->whereDate('tanggal_order', '<=', $end)
            ->sum('total_order');

        $poAktif = (int) DB::table('orders')
            ->where('status', 'pending')
            ->count();

        $stock = DB::table('items')
            ->selectRaw(
                'COUNT(*) as total_produk,
                COALESCE(SUM(stok_sekarang), 0) as total_stok,
                COALESCE(SUM(stok_sekarang * harga_beli), 0) as nilai_persediaan'
            )
            ->first();

        return [
            'total_penjualan' => (float) ($sales->total_penjualan ?? 0),
            'total_pembelian' => $totalPembelian,
            'total_stok' => (int) ($stock->total_stok ?? 0),
            'total_transaksi' => (int) ($sales->total_transaksi ?? 0),
            'total_produk' => (int) ($stock->total_produk ?? 0),
            'nilai_persediaan' => (float) ($stock->nilai_persediaan ?? 0),
            'po_aktif' => $poAktif,
        ];
    }

    /**
     * @return list<array{key: string, label: string, penjualan: float, pembelian: float}>
     */
    private function trend(string $start, string $end, string $groupBy): array
    {
        $startDate = CarbonImmutable::parse($start)->startOfDay();
        $endDate = CarbonImmutable::parse($end)->startOfDay();

        $salesByDate = DB::table('sales')
            ->where('status', 'lunas')
            ->whereDate('tanggal_transaksi', '>=', $start)
            ->whereDate('tanggal_transaksi', '<=', $end)
            ->selectRaw('DATE(tanggal_transaksi) as bucket, SUM(total_bayar) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $purchasesByDate = DB::table('orders')
            ->where('status', 'selesai')
            ->whereDate('tanggal_order', '>=', $start)
            ->whereDate('tanggal_order', '<=', $end)
            ->selectRaw('DATE(tanggal_order) as bucket, SUM(total_order) as total')
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $salesBuckets = [];
        foreach ($salesByDate as $date => $total) {
            $key = $this->bucketKey((string) $date, $groupBy);
            $salesBuckets[$key] = ($salesBuckets[$key] ?? 0.0) + (float) $total;
        }

        $purchaseBuckets = [];
        foreach ($purchasesByDate as $date => $total) {
            $key = $this->bucketKey((string) $date, $groupBy);
            $purchaseBuckets[$key] = ($purchaseBuckets[$key] ?? 0.0) + (float) $total;
        }

        $points = [];

        if ($groupBy === 'month') {
            $cursor = $startDate->startOfMonth();

            while ($cursor->lte($endDate)) {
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

        $cursor = $groupBy === 'week'
            ? $startDate->startOfWeek(CarbonInterface::MONDAY)
            : $startDate;

        while ($cursor->lte($endDate)) {
            $key = $cursor->toDateString();
            $points[] = [
                'key' => $key,
                'label' => ReportQuerySupport::dayLabel($cursor),
                'penjualan' => (float) ($salesBuckets[$key] ?? 0),
                'pembelian' => (float) ($purchaseBuckets[$key] ?? 0),
            ];
            $cursor = $groupBy === 'week' ? $cursor->addWeek() : $cursor->addDay();
        }

        return $points;
    }

    private function bucketKey(string $date, string $groupBy): string
    {
        $parsed = CarbonImmutable::parse($date);

        return match ($groupBy) {
            'month' => $parsed->format('Y-m'),
            'week' => $parsed->startOfWeek(CarbonInterface::MONDAY)->toDateString(),
            default => $parsed->toDateString(),
        };
    }
}
