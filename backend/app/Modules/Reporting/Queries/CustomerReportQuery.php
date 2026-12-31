<?php

namespace App\Modules\Reporting\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class CustomerReportQuery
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
                "COUNT(*) as total_transaksi,
                COALESCE(SUM(CASE WHEN sales.status = 'lunas' THEN sales.total_bayar ELSE 0 END), 0) as total_belanja,
                COALESCE(SUM(CASE WHEN sales.status = 'lunas' THEN sales.diskon ELSE 0 END), 0) as total_diskon,
                COUNT(DISTINCT CASE WHEN sales.id_customer IS NOT NULL THEN sales.id_customer END) as jumlah_pelanggan,
                COALESCE(SUM(sale_agg.jumlah_produk), 0) as total_produk"
            )
            ->first();

        return [
            'total_transaksi' => (int) ($row->total_transaksi ?? 0),
            'total_belanja' => (float) ($row->total_belanja ?? 0),
            'total_diskon' => (float) ($row->total_diskon ?? 0),
            'jumlah_pelanggan' => (int) ($row->jumlah_pelanggan ?? 0),
            'total_produk' => (int) ($row->total_produk ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $sortBy = (string) ($filters['sort_by'] ?? 'tanggal_transaksi');
        $allowed = ['tanggal_transaksi', 'no_transaksi', 'total_bayar', 'total_belanja'];

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'tanggal_transaksi';
        }

        $sortDir = ReportQuerySupport::sortDirection($filters, 'desc');

        return $this->base($filters)
            ->select([
                'sales.id_sale',
                'sales.no_transaksi',
                'sales.tanggal_transaksi',
                'sales.id_customer',
                'sales.total_belanja',
                'sales.diskon',
                'sales.total_bayar',
                'sales.metode_pembayaran',
                'sales.status',
                'customers.kode_customer',
                'customers.nama_customer',
                'customers.tipe_pelanggan',
                'customers.poin_member',
                'users.nama_lengkap as nama_kasir',
                DB::raw('COALESCE(sale_agg.jumlah_produk, 0) as jumlah_produk'),
            ])
            ->orderBy('sales.'.$sortBy, $sortDir)
            ->orderBy('sales.id_sale', $sortDir);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function base(array $filters): Builder
    {
        [$start, $end] = ReportQuerySupport::dateBounds($filters);
        $search = trim((string) ($filters['search'] ?? ''));

        $saleAggregate = DB::table('sale_details')
            ->selectRaw('id_sale, SUM(qty) as jumlah_produk')
            ->groupBy('id_sale');

        return DB::table('sales')
            ->leftJoin('customers', 'customers.id_customer', '=', 'sales.id_customer')
            ->leftJoin('users', 'users.id_user', '=', 'sales.id_user')
            ->leftJoinSub($saleAggregate, 'sale_agg', function ($join): void {
                $join->on('sale_agg.id_sale', '=', 'sales.id_sale');
            })
            ->when($start !== null, fn (Builder $query) => $query->whereDate('sales.tanggal_transaksi', '>=', $start))
            ->when($end !== null, fn (Builder $query) => $query->whereDate('sales.tanggal_transaksi', '<=', $end))
            ->when(! empty($filters['id_customer']), fn (Builder $query) => $query->where('sales.id_customer', (int) $filters['id_customer']))
            ->when(! empty($filters['tipe_pelanggan']), fn (Builder $query) => $query->where('customers.tipe_pelanggan', (string) $filters['tipe_pelanggan']))
            ->when(! empty($filters['status']), fn (Builder $query) => $query->where('sales.status', (string) $filters['status']))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('customers.nama_customer', 'like', $term)
                        ->orWhere('customers.kode_customer', 'like', $term)
                        ->orWhere('sales.no_transaksi', 'like', $term)
                        ->orWhere('users.nama_lengkap', 'like', $term);
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapRow(object $row): array
    {
        $customerName = $row->nama_customer !== null ? (string) $row->nama_customer : null;
        $hasCustomer = $row->id_customer !== null;

        return [
            'id_sale' => (int) $row->id_sale,
            'no_transaksi' => (string) $row->no_transaksi,
            'tanggal_transaksi' => ReportQuerySupport::isoDateTime($row->tanggal_transaksi),
            'id_customer' => $hasCustomer ? (int) $row->id_customer : null,
            'kode_customer' => $row->kode_customer !== null ? (string) $row->kode_customer : null,
            'nama_customer' => $customerName,
            'nama_pelanggan' => $customerName ?? 'Pelanggan Umum',
            'tipe_pelanggan' => $row->tipe_pelanggan !== null ? (string) $row->tipe_pelanggan : 'umum',
            'poin_member' => $hasCustomer ? (int) $row->poin_member : 0,
            'jumlah_produk' => (int) ($row->jumlah_produk ?? 0),
            'total_belanja' => (float) $row->total_belanja,
            'diskon' => (float) $row->diskon,
            'total_bayar' => (float) $row->total_bayar,
            'metode_pembayaran' => (string) $row->metode_pembayaran,
            'status' => (string) $row->status,
            'nama_kasir' => $row->nama_kasir !== null ? (string) $row->nama_kasir : null,
        ];
    }
}
