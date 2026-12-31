<?php

namespace App\Modules\Reporting\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BestSellerReportQuery
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function paginate(array $filters): array
    {
        $perPage = ReportQuerySupport::perPage($filters);
        $paginator = $this->query($filters)->paginate($perPage);
        $summary = $this->summary($filters);
        $totalRevenue = (float) $summary['total_omzet'];
        $offset = ($paginator->currentPage() - 1) * $paginator->perPage();

        $rows = [];
        foreach ($paginator->items() as $index => $row) {
            $rows[] = self::mapRow($row, $offset + $index + 1, $totalRevenue);
        }

        return [
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'summary' => $summary,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function top(array $filters, int $limit = 5): array
    {
        $summary = $this->summary($filters);
        $totalRevenue = (float) $summary['total_omzet'];
        $rows = $this->query($filters)->limit($limit)->get()->all();

        return array_map(
            static fn (object $row, int $index): array => self::mapRow($row, $index + 1, $totalRevenue),
            $rows,
            array_keys($rows),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function rowsForExport(array $filters): array
    {
        $summary = $this->summary($filters);
        $totalRevenue = (float) $summary['total_omzet'];
        $rows = $this->query($filters)->get()->all();

        $mapped = [];
        foreach ($rows as $index => $row) {
            $mapped[] = self::mapRow($row, $index + 1, $totalRevenue);
        }

        return $mapped;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|float>
     */
    public function summary(array $filters): array
    {
        $row = $this->base($filters)
            ->selectRaw(
                'COALESCE(SUM(sale_details.qty), 0) as total_qty_terjual,
                COALESCE(SUM(sale_details.subtotal), 0) as total_omzet,
                COUNT(DISTINCT sale_details.id_item) as jumlah_produk'
            )
            ->first();

        return [
            'total_qty_terjual' => (int) ($row->total_qty_terjual ?? 0),
            'total_omzet' => (float) ($row->total_omzet ?? 0),
            'jumlah_produk' => (int) ($row->jumlah_produk ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $sortBy = (string) ($filters['sort_by'] ?? 'qty_terjual');
        $allowed = ['qty_terjual', 'total_omzet', 'nama_item', 'kode_barcode'];

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'qty_terjual';
        }

        $defaultDir = in_array($sortBy, ['nama_item', 'kode_barcode'], true) ? 'asc' : 'desc';
        $sortDir = ReportQuerySupport::sortDirection($filters, $defaultDir);

        return $this->base($filters)
            ->groupBy('items.id_item', 'items.kode_barcode', 'items.nama_item', 'items.satuan', 'categories.nama_kategori')
            ->selectRaw(
                'items.id_item,
                items.kode_barcode,
                items.nama_item,
                items.satuan,
                categories.nama_kategori,
                SUM(sale_details.qty) as qty_terjual,
                SUM(sale_details.subtotal) as total_omzet'
            )
            ->orderBy($sortBy, $sortDir)
            ->orderBy('items.id_item', 'asc');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function base(array $filters): Builder
    {
        [$start, $end] = ReportQuerySupport::dateBounds($filters);
        $search = trim((string) ($filters['search'] ?? ''));

        return DB::table('sale_details')
            ->join('sales', 'sales.id_sale', '=', 'sale_details.id_sale')
            ->join('items', 'items.id_item', '=', 'sale_details.id_item')
            ->leftJoin('categories', 'categories.id_kategori', '=', 'items.id_kategori')
            ->where('sales.status', 'lunas')
            ->when($start !== null, fn (Builder $query) => $query->whereDate('sales.tanggal_transaksi', '>=', $start))
            ->when($end !== null, fn (Builder $query) => $query->whereDate('sales.tanggal_transaksi', '<=', $end))
            ->when(! empty($filters['id_kategori']), fn (Builder $query) => $query->where('items.id_kategori', (int) $filters['id_kategori']))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('items.kode_barcode', 'like', $term)
                        ->orWhere('items.nama_item', 'like', $term);
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapRow(object $row, int $rank, float $totalRevenue): array
    {
        $revenue = (float) $row->total_omzet;

        return [
            'peringkat' => $rank,
            'id_item' => (int) $row->id_item,
            'kode_barcode' => (string) $row->kode_barcode,
            'nama_item' => (string) $row->nama_item,
            'satuan' => (string) $row->satuan,
            'kategori' => $row->nama_kategori !== null ? (string) $row->nama_kategori : null,
            'qty_terjual' => (int) $row->qty_terjual,
            'total_omzet' => $revenue,
            'kontribusi' => $totalRevenue > 0 ? round(($revenue / $totalRevenue) * 100, 2) : 0.0,
        ];
    }
}
