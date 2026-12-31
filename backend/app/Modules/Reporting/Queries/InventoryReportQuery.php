<?php

namespace App\Modules\Reporting\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class InventoryReportQuery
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
        $base = DB::table('items')
            ->when(! empty($filters['id_kategori']), fn (Builder $query) => $query->where('items.id_kategori', (int) $filters['id_kategori']));

        $row = (clone $base)
            ->selectRaw(
                'COUNT(*) as total_produk,
                COALESCE(SUM(items.stok_sekarang), 0) as total_stok,
                COALESCE(SUM(items.stok_sekarang * items.harga_beli), 0) as nilai_persediaan,
                COALESCE(SUM(CASE WHEN items.stok_sekarang <= 0 THEN 1 ELSE 0 END), 0) as habis,
                COALESCE(SUM(CASE WHEN items.stok_sekarang > 0 AND items.stok_sekarang * 2 <= items.stok_minimum THEN 1 ELSE 0 END), 0) as kritis,
                COALESCE(SUM(CASE WHEN items.stok_sekarang > 0 AND items.stok_sekarang * 2 > items.stok_minimum AND items.stok_sekarang <= items.stok_minimum THEN 1 ELSE 0 END), 0) as menipis,
                COALESCE(SUM(CASE WHEN items.stok_sekarang > items.stok_minimum THEN 1 ELSE 0 END), 0) as aman'
            )
            ->first();

        $habis = (int) ($row->habis ?? 0);
        $kritis = (int) ($row->kritis ?? 0);
        $menipis = (int) ($row->menipis ?? 0);
        $aman = (int) ($row->aman ?? 0);

        return [
            'total_produk' => (int) ($row->total_produk ?? 0),
            'total_stok' => (int) ($row->total_stok ?? 0),
            'nilai_persediaan' => (float) ($row->nilai_persediaan ?? 0),
            'stok_minimum' => $habis + $kritis + $menipis,
            'kritis' => $habis + $kritis,
            'menipis' => $menipis,
            'habis' => $habis,
            'aman' => $aman,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $sortBy = (string) ($filters['sort_by'] ?? 'nama_item');
        $allowed = ['nama_item', 'kode_barcode', 'stok_sekarang', 'stok_minimum', 'nilai_persediaan'];

        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'nama_item';
        }

        $sortDir = ReportQuerySupport::sortDirection($filters, 'asc');
        $search = trim((string) ($filters['search'] ?? ''));

        $query = $this->base($filters)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('items.kode_barcode', 'like', $term)
                        ->orWhere('items.nama_item', 'like', $term);
                });
            })
            ->when(! empty($filters['status_stok']), function (Builder $query) use ($filters): void {
                $condition = ReportQuerySupport::stockStatusCondition((string) $filters['status_stok']);

                if ($condition !== null) {
                    $query->whereRaw($condition);
                }
            })
            ->select([
                'items.id_item',
                'items.kode_barcode',
                'items.nama_item',
                'items.satuan',
                'items.harga_beli',
                'items.harga_jual',
                'items.stok_awal',
                'items.stok_sekarang',
                'items.stok_minimum',
                'categories.nama_kategori',
            ]);

        if ($sortBy === 'nilai_persediaan') {
            $query->orderByRaw('items.stok_sekarang * items.harga_beli '.$sortDir);
        } else {
            $query->orderBy('items.'.$sortBy, $sortDir);
        }

        return $query->orderBy('items.id_item');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function base(array $filters): Builder
    {
        return DB::table('items')
            ->leftJoin('categories', 'categories.id_kategori', '=', 'items.id_kategori')
            ->when(! empty($filters['id_kategori']), fn (Builder $query) => $query->where('items.id_kategori', (int) $filters['id_kategori']));
    }

    /**
     * @return array<string, mixed>
     */
    private static function mapRow(object $row): array
    {
        $stock = (int) $row->stok_sekarang;
        $minimum = (int) $row->stok_minimum;

        return [
            'id_item' => (int) $row->id_item,
            'kode_barcode' => (string) $row->kode_barcode,
            'nama_item' => (string) $row->nama_item,
            'satuan' => (string) $row->satuan,
            'kategori' => $row->nama_kategori !== null ? (string) $row->nama_kategori : null,
            'harga_beli' => (float) $row->harga_beli,
            'harga_jual' => (float) $row->harga_jual,
            'stok_awal' => (int) $row->stok_awal,
            'stok_sekarang' => $stock,
            'stok_minimum' => $minimum,
            'nilai_persediaan' => round($stock * (float) $row->harga_beli, 2),
            'status_stok' => ReportQuerySupport::stockStatus($stock, $minimum),
            'stok_menipis' => $stock <= $minimum,
        ];
    }
}
