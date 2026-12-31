<?php

namespace App\Modules\Reporting\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PurchaseReportQuery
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
                "COUNT(*) as total_po,
                COALESCE(SUM(CASE WHEN orders.status = 'selesai' THEN orders.total_order ELSE 0 END), 0) as total_pembelian,
                COALESCE(SUM(CASE WHEN orders.status = 'pending' THEN 1 ELSE 0 END), 0) as po_aktif,
                COALESCE(SUM(CASE WHEN orders.status = 'selesai' THEN 1 ELSE 0 END), 0) as po_selesai,
                COALESCE(SUM(order_agg.jumlah_produk), 0) as total_produk"
            )
            ->first();

        return [
            'total_po' => (int) ($row->total_po ?? 0),
            'total_pembelian' => (float) ($row->total_pembelian ?? 0),
            'po_aktif' => (int) ($row->po_aktif ?? 0),
            'po_selesai' => (int) ($row->po_selesai ?? 0),
            'total_produk' => (int) ($row->total_produk ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $sortBy = (string) ($filters['sort_by'] ?? 'tanggal_order');
        $allowed = ['tanggal_order', 'no_order', 'total_order', 'status'];

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'tanggal_order';
        }

        $sortDir = ReportQuerySupport::sortDirection($filters, 'desc');

        return $this->base($filters)
            ->select([
                'orders.id_order',
                'orders.no_order',
                'orders.tanggal_order',
                'orders.total_order',
                'orders.status',
                'orders.keterangan',
                'suppliers.kode_supplier',
                'suppliers.nama_supplier',
                'users.nama_lengkap as nama_petugas',
                DB::raw('COALESCE(order_agg.jumlah_produk, 0) as jumlah_produk'),
                DB::raw('receipt_agg.tanggal_penerimaan as tanggal_penerimaan'),
            ])
            ->orderBy('orders.'.$sortBy, $sortDir)
            ->orderBy('orders.id_order', $sortDir);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function base(array $filters): Builder
    {
        [$start, $end] = ReportQuerySupport::dateBounds($filters);
        $search = trim((string) ($filters['search'] ?? ''));

        $orderAggregate = DB::table('order_details')
            ->selectRaw('id_order, SUM(qty) as jumlah_produk')
            ->groupBy('id_order');

        $receiptAggregate = DB::table('stock_mutations')
            ->selectRaw('no_referensi, MIN(tanggal_mutasi) as tanggal_penerimaan')
            ->where('jenis_mutasi', 'masuk')
            ->groupBy('no_referensi');

        return DB::table('orders')
            ->leftJoin('suppliers', 'suppliers.id_supplier', '=', 'orders.id_supplier')
            ->leftJoin('users', 'users.id_user', '=', 'orders.id_user')
            ->leftJoinSub($orderAggregate, 'order_agg', function ($join): void {
                $join->on('order_agg.id_order', '=', 'orders.id_order');
            })
            ->leftJoinSub($receiptAggregate, 'receipt_agg', function ($join): void {
                $join->on('receipt_agg.no_referensi', '=', 'orders.no_order');
            })
            ->when($start !== null, fn (Builder $query) => $query->whereDate('orders.tanggal_order', '>=', $start))
            ->when($end !== null, fn (Builder $query) => $query->whereDate('orders.tanggal_order', '<=', $end))
            ->when(! empty($filters['id_supplier']), fn (Builder $query) => $query->where('orders.id_supplier', (int) $filters['id_supplier']))
            ->when(! empty($filters['status']), fn (Builder $query) => $query->where('orders.status', (string) $filters['status']))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('orders.no_order', 'like', $term)
                        ->orWhere('suppliers.nama_supplier', 'like', $term)
                        ->orWhere('orders.keterangan', 'like', $term);
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapRow(object $row): array
    {
        return [
            'id_order' => (int) $row->id_order,
            'no_order' => (string) $row->no_order,
            'tanggal_order' => ReportQuerySupport::isoDateTime($row->tanggal_order),
            'kode_supplier' => $row->kode_supplier !== null ? (string) $row->kode_supplier : null,
            'nama_supplier' => $row->nama_supplier !== null ? (string) $row->nama_supplier : null,
            'jumlah_produk' => (int) ($row->jumlah_produk ?? 0),
            'total_order' => (float) $row->total_order,
            'status' => (string) $row->status,
            'tanggal_penerimaan' => ReportQuerySupport::isoDateTime($row->tanggal_penerimaan),
            'nama_petugas' => $row->nama_petugas !== null ? (string) $row->nama_petugas : null,
            'keterangan' => $row->keterangan !== null ? (string) $row->keterangan : null,
        ];
    }
}
