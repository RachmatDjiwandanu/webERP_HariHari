<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Models\Item;
use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\MutationType;
use Illuminate\Database\Eloquent\Builder;

class SummarizeStockMutationsAction
{
    /**
     * @return array{
     *     stok_awal: int,
     *     stok_akhir: int,
     *     total_masuk: int,
     *     total_keluar: int,
     *     selisih: int,
     *     jumlah_mutasi: int,
     *     total_transaksi: int
     * }
     */
    public function handle(?string $dateFrom = null, ?string $dateTo = null, ?int $itemId = null): array
    {
        $currentStock = (int) Item::query()
            ->when($itemId !== null, fn (Builder $query) => $query->whereKey($itemId))
            ->sum('stok_sekarang');

        $netAfter = 0;

        if ($dateTo !== null) {
            $afterBase = StockMutation::query()
                ->when($itemId !== null, fn (Builder $query) => $query->where('id_item', $itemId))
                ->whereDate('tanggal_mutasi', '>', $dateTo);

            $netAfter = (int) (clone $afterBase)->where('jenis_mutasi', MutationType::Masuk->value)->sum('qty')
                - (int) (clone $afterBase)->where('jenis_mutasi', MutationType::Keluar->value)->sum('qty');
        }

        $stokAkhir = $currentStock - $netAfter;

        $rangeBase = StockMutation::query()
            ->when($itemId !== null, fn (Builder $query) => $query->where('id_item', $itemId))
            ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('tanggal_mutasi', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('tanggal_mutasi', '<=', $dateTo));

        $totalMasuk = (int) (clone $rangeBase)->where('jenis_mutasi', MutationType::Masuk->value)->sum('qty');
        $totalKeluar = (int) (clone $rangeBase)->where('jenis_mutasi', MutationType::Keluar->value)->sum('qty');
        $selisih = $totalMasuk - $totalKeluar;

        return [
            'stok_awal' => $stokAkhir - $selisih,
            'stok_akhir' => $stokAkhir,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'selisih' => $selisih,
            'jumlah_mutasi' => (clone $rangeBase)->count(),
            'total_transaksi' => (clone $rangeBase)->distinct()->count('no_referensi'),
        ];
    }
}
