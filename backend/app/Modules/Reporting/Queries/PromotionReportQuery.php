<?php

namespace App\Modules\Reporting\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PromotionReportQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function paginate(array $filters): array
    {
        $paginator = $this->query($filters)->paginate(ReportQuerySupport::perPage($filters));

        return [
            'data' => array_map(
                static fn (object $row): array => self::mapRow($row),
                $paginator->items(),
            ),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'summary' => $this->summary($filters),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function rowsForExport(array $filters): array
    {
        return array_map(
            static fn (object $row): array => self::mapRow($row),
            $this->query($filters)->get()->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float>
     */
    public function summary(array $filters): array
    {
        $row = $this->base($filters)
            ->selectRaw(
                "COUNT(*) as total_promosi,
                COALESCE(SUM(CASE WHEN promotions.status = 'aktif' THEN 1 ELSE 0 END), 0) as promosi_aktif,
                COALESCE(SUM(COALESCE(promo_agg.jumlah_transaksi, 0)), 0) as total_transaksi,
                COALESCE(SUM(COALESCE(promo_agg.total_diskon, 0)), 0) as total_diskon,
                COALESCE(SUM(COALESCE(promo_agg.total_penjualan, 0)), 0) as total_penjualan"
            )
            ->first();

        return [
            'total_promosi' => (int) ($row->total_promosi ?? 0),
            'promosi_aktif' => (int) ($row->promosi_aktif ?? 0),
            'total_transaksi' => (int) ($row->total_transaksi ?? 0),
            'total_diskon' => (float) ($row->total_diskon ?? 0),
            'total_penjualan' => (float) ($row->total_penjualan ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $sortBy = (string) ($filters['sort_by'] ?? 'tanggal_mulai');
        $columns = [
            'nama_promo' => 'promotions.nama_promo',
            'kode_promo' => 'promotions.kode_promo',
            'tanggal_mulai' => 'promotions.tanggal_mulai',
            'tanggal_selesai' => 'promotions.tanggal_selesai',
            'jumlah_transaksi' => 'COALESCE(promo_agg.jumlah_transaksi, 0)',
            'total_diskon' => 'COALESCE(promo_agg.total_diskon, 0)',
            'total_penjualan' => 'COALESCE(promo_agg.total_penjualan, 0)',
        ];

        if (! array_key_exists($sortBy, $columns)) {
            $sortBy = 'tanggal_mulai';
        }

        $defaultDir = in_array($sortBy, ['nama_promo', 'kode_promo'], true) ? 'asc' : 'desc';
        $sortDir = ReportQuerySupport::sortDirection($filters, $defaultDir);
        $orderExpression = $columns[$sortBy];

        return $this->base($filters)
            ->select([
                'promotions.id_promotion',
                'promotions.kode_promo',
                'promotions.nama_promo',
                'promotions.tipe_diskon',
                'promotions.nilai_diskon',
                'promotions.min_belanja',
                'promotions.target_pelanggan',
                'promotions.tanggal_mulai',
                'promotions.tanggal_selesai',
                'promotions.status',
                DB::raw('COALESCE(promo_agg.jumlah_transaksi, 0) as jumlah_transaksi'),
                DB::raw('COALESCE(promo_agg.total_diskon, 0) as total_diskon'),
                DB::raw('COALESCE(promo_agg.total_penjualan, 0) as total_penjualan'),
            ])
            ->orderByRaw($orderExpression.' '.$sortDir)
            ->orderBy('promotions.id_promotion', $sortDir);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function base(array $filters): Builder
    {
        [$start, $end] = ReportQuerySupport::dateBounds($filters);
        $search = trim((string) ($filters['search'] ?? ''));

        $salesAggregate = DB::table('sales')
            ->selectRaw(
                'id_promotion,
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(diskon), 0) as total_diskon,
                COALESCE(SUM(total_bayar), 0) as total_penjualan'
            )
            ->where('status', 'lunas')
            ->whereNotNull('id_promotion')
            ->when($start !== null, fn (Builder $query) => $query->whereDate('tanggal_transaksi', '>=', $start))
            ->when($end !== null, fn (Builder $query) => $query->whereDate('tanggal_transaksi', '<=', $end))
            ->groupBy('id_promotion');

        return DB::table('promotions')
            ->leftJoinSub($salesAggregate, 'promo_agg', function ($join): void {
                $join->on('promo_agg.id_promotion', '=', 'promotions.id_promotion');
            })
            ->when($start !== null, fn (Builder $query) => $query->whereDate('promotions.tanggal_selesai', '>=', $start))
            ->when($end !== null, fn (Builder $query) => $query->whereDate('promotions.tanggal_mulai', '<=', $end))
            ->when(! empty($filters['status']), fn (Builder $query) => $query->where('promotions.status', (string) $filters['status']))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('promotions.kode_promo', 'like', $term)
                        ->orWhere('promotions.nama_promo', 'like', $term);
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapRow(object $row): array
    {
        return [
            'id_promotion' => (int) $row->id_promotion,
            'kode_promo' => (string) $row->kode_promo,
            'nama_promo' => (string) $row->nama_promo,
            'tipe_diskon' => (string) $row->tipe_diskon,
            'nilai_diskon' => (float) $row->nilai_diskon,
            'min_belanja' => (float) $row->min_belanja,
            'target_pelanggan' => (string) $row->target_pelanggan,
            'tanggal_mulai' => ReportQuerySupport::dateOnly($row->tanggal_mulai),
            'tanggal_selesai' => ReportQuerySupport::dateOnly($row->tanggal_selesai),
            'status' => (string) $row->status,
            'jumlah_transaksi' => (int) $row->jumlah_transaksi,
            'total_diskon' => (float) $row->total_diskon,
            'total_penjualan' => (float) $row->total_penjualan,
        ];
    }
}
