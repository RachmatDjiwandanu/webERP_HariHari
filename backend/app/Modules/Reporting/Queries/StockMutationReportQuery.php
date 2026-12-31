<?php

namespace App\Modules\Reporting\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StockMutationReportQuery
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
     * @return array<string, int>
     */
    public function summary(array $filters): array
    {
        $row = $this->base($filters, false)
            ->selectRaw(
                "COUNT(*) as jumlah_mutasi,
                COALESCE(SUM(CASE WHEN stock_mutations.jenis_mutasi = 'masuk' THEN stock_mutations.qty ELSE 0 END), 0) as total_masuk,
                COALESCE(SUM(CASE WHEN stock_mutations.jenis_mutasi = 'keluar' THEN stock_mutations.qty ELSE 0 END), 0) as total_keluar"
            )
            ->first();

        $masuk = (int) ($row->total_masuk ?? 0);
        $keluar = (int) ($row->total_keluar ?? 0);

        return [
            'jumlah_mutasi' => (int) ($row->jumlah_mutasi ?? 0),
            'total_masuk' => $masuk,
            'total_keluar' => $keluar,
            'selisih' => $masuk - $keluar,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $sortBy = (string) ($filters['sort_by'] ?? 'tanggal_mutasi');
        $allowed = ['tanggal_mutasi', 'no_referensi', 'qty', 'stok_akhir'];

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'tanggal_mutasi';
        }

        $sortDir = ReportQuerySupport::sortDirection($filters, 'desc');

        return $this->base($filters, true)
            ->select([
                'stock_mutations.id_mutasi',
                'stock_mutations.no_referensi',
                'stock_mutations.jenis_mutasi',
                'stock_mutations.stok_awal',
                'stock_mutations.qty',
                'stock_mutations.stok_akhir',
                'stock_mutations.tanggal_mutasi',
                'stock_mutations.keterangan',
                'items.id_item',
                'items.kode_barcode',
                'items.nama_item',
                'items.satuan',
                DB::raw("COALESCE(suppliers.nama_supplier, customers.nama_customer, stock_mutations.keterangan, '-') as sumber_tujuan"),
                DB::raw('COALESCE(order_users.nama_lengkap, sale_users.nama_lengkap) as petugas'),
            ])
            ->orderBy('stock_mutations.'.$sortBy, $sortDir)
            ->orderBy('stock_mutations.id_mutasi', $sortDir);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function base(array $filters, bool $applyType): Builder
    {
        [$start, $end] = ReportQuerySupport::dateBounds($filters);
        $search = trim((string) ($filters['search'] ?? ''));

        return DB::table('stock_mutations')
            ->join('items', 'items.id_item', '=', 'stock_mutations.id_item')
            ->leftJoin('orders', 'orders.no_order', '=', 'stock_mutations.no_referensi')
            ->leftJoin('suppliers', 'suppliers.id_supplier', '=', 'orders.id_supplier')
            ->leftJoin('users as order_users', 'order_users.id_user', '=', 'orders.id_user')
            ->leftJoin('sales', 'sales.no_transaksi', '=', 'stock_mutations.no_referensi')
            ->leftJoin('customers', 'customers.id_customer', '=', 'sales.id_customer')
            ->leftJoin('users as sale_users', 'sale_users.id_user', '=', 'sales.id_user')
            ->when($start !== null, fn (Builder $query) => $query->whereDate('stock_mutations.tanggal_mutasi', '>=', $start))
            ->when($end !== null, fn (Builder $query) => $query->whereDate('stock_mutations.tanggal_mutasi', '<=', $end))
            ->when($applyType && ! empty($filters['jenis_mutasi']), fn (Builder $query) => $query->where('stock_mutations.jenis_mutasi', (string) $filters['jenis_mutasi']))
            ->when(! empty($filters['id_item']), fn (Builder $query) => $query->where('stock_mutations.id_item', (int) $filters['id_item']))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('items.kode_barcode', 'like', $term)
                        ->orWhere('items.nama_item', 'like', $term)
                        ->orWhere('stock_mutations.no_referensi', 'like', $term)
                        ->orWhere('stock_mutations.keterangan', 'like', $term)
                        ->orWhere('suppliers.nama_supplier', 'like', $term)
                        ->orWhere('customers.nama_customer', 'like', $term);
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapRow(object $row): array
    {
        return [
            'id_mutasi' => (int) $row->id_mutasi,
            'no_referensi' => (string) $row->no_referensi,
            'tanggal_mutasi' => ReportQuerySupport::isoDateTime($row->tanggal_mutasi),
            'jenis_mutasi' => (string) $row->jenis_mutasi,
            'id_item' => (int) $row->id_item,
            'kode_barcode' => (string) $row->kode_barcode,
            'nama_item' => (string) $row->nama_item,
            'satuan' => (string) $row->satuan,
            'stok_awal' => (int) $row->stok_awal,
            'qty' => (int) $row->qty,
            'stok_akhir' => (int) $row->stok_akhir,
            'sumber_tujuan' => (string) $row->sumber_tujuan,
            'petugas' => $row->petugas !== null ? (string) $row->petugas : null,
            'keterangan' => $row->keterangan !== null ? (string) $row->keterangan : null,
        ];
    }
}
