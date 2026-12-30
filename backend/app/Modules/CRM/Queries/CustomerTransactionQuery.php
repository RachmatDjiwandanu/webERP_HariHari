<?php

namespace App\Modules\CRM\Queries;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerTransactionQuery
{
    /**
     * @return array{total_transaksi: int, total_belanja: float}
     */
    public function getSummaryForCustomer(int $customerId): array
    {
        if (! Schema::hasTable('sales')) {
            return [
                'total_transaksi' => 0,
                'total_belanja' => 0.0,
            ];
        }

        $row = DB::table('sales')
            ->where('id_customer', $customerId)
            ->where('status', 'lunas')
            ->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(total_bayar), 0) as total_belanja')
            ->first();

        return [
            'total_transaksi' => (int) ($row->total_transaksi ?? 0),
            'total_belanja' => round((float) ($row->total_belanja ?? 0), 2),
        ];
    }

    /**
     * @param  array{date_from?: ?string, date_to?: ?string, status?: ?string}  $filters
     */
    public function paginateForCustomer(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        if (! Schema::hasTable('sales')) {
            return new LengthAwarePaginator([], 0, $perPage, 1);
        }

        $query = DB::table('sales')
            ->leftJoin('promotions', 'sales.id_promotion', '=', 'promotions.id_promotion')
            ->where('sales.id_customer', $customerId)
            ->select([
                'sales.id_sale',
                'sales.no_transaksi',
                'sales.tanggal_transaksi',
                'sales.total_belanja',
                'sales.diskon',
                'sales.total_bayar',
                'sales.metode_pembayaran',
                'sales.status',
                'sales.id_promotion',
                'promotions.kode_promo',
                'promotions.nama_promo',
            ]);

        if (! empty($filters['date_from'])) {
            $query->whereDate('sales.tanggal_transaksi', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('sales.tanggal_transaksi', '<=', $filters['date_to']);
        }

        if (! empty($filters['status'])) {
            $query->where('sales.status', $filters['status']);
        }

        $paginator = $query
            ->orderByDesc('sales.tanggal_transaksi')
            ->orderByDesc('sales.id_sale')
            ->paginate($perPage);

        $saleIds = collect($paginator->items())->pluck('id_sale')->all();
        $detailsBySale = $this->fetchDetailsBySaleIds($saleIds);

        $transformed = collect($paginator->items())->map(function (object $sale) use ($detailsBySale): array {
            return [
                'id_sale' => (int) $sale->id_sale,
                'no_transaksi' => $sale->no_transaksi,
                'tanggal_transaksi' => $sale->tanggal_transaksi,
                'total_belanja' => round((float) $sale->total_belanja, 2),
                'diskon' => round((float) $sale->diskon, 2),
                'total_bayar' => round((float) $sale->total_bayar, 2),
                'metode_pembayaran' => $sale->metode_pembayaran,
                'status' => $sale->status,
                'promotion' => $sale->id_promotion ? [
                    'id_promotion' => (int) $sale->id_promotion,
                    'kode_promo' => $sale->kode_promo,
                    'nama_promo' => $sale->nama_promo,
                ] : null,
                'details' => $detailsBySale[(int) $sale->id_sale] ?? [],
            ];
        });

        $paginator->setCollection($transformed);

        return $paginator;
    }

    public function getPromotionUsageCount(int $promotionId): int
    {
        if (! Schema::hasTable('sales')) {
            return 0;
        }

        return (int) DB::table('sales')
            ->where('id_promotion', $promotionId)
            ->where('status', '!=', 'batal')
            ->count();
    }

    /**
     * @param  list<int>  $saleIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function fetchDetailsBySaleIds(array $saleIds): array
    {
        if ($saleIds === [] || ! Schema::hasTable('sale_details')) {
            return [];
        }

        $hasItemsTable = Schema::hasTable('items');

        $query = DB::table('sale_details')
            ->whereIn('sale_details.id_sale', $saleIds);

        if ($hasItemsTable) {
            $query->leftJoin('items', 'sale_details.id_item', '=', 'items.id_item')
                ->select([
                    'sale_details.id_sale_detail',
                    'sale_details.id_sale',
                    'sale_details.id_item',
                    'sale_details.qty',
                    'sale_details.harga_jual',
                    'sale_details.subtotal',
                    'items.kode_barcode',
                    'items.nama_item',
                    'items.satuan',
                ]);
        } else {
            $query->select([
                'sale_details.id_sale_detail',
                'sale_details.id_sale',
                'sale_details.id_item',
                'sale_details.qty',
                'sale_details.harga_jual',
                'sale_details.subtotal',
            ]);
        }

        $grouped = [];

        foreach ($query->get() as $detail) {
            $saleId = (int) $detail->id_sale;

            $grouped[$saleId][] = [
                'id_sale_detail' => (int) $detail->id_sale_detail,
                'id_item' => (int) $detail->id_item,
                'kode_barcode' => $hasItemsTable ? ($detail->kode_barcode ?? null) : null,
                'nama_item' => $hasItemsTable ? ($detail->nama_item ?? null) : null,
                'satuan' => $hasItemsTable ? ($detail->satuan ?? null) : null,
                'qty' => (int) $detail->qty,
                'harga_jual' => round((float) $detail->harga_jual, 2),
                'subtotal' => round((float) $detail->subtotal, 2),
            ];
        }

        return $grouped;
    }
}
