<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Models\Item;
use Illuminate\Database\Eloquent\Collection;

class CheckLowStockAction
{
    /**
     * @return Collection<int, Item>
     */
    public function handle(): Collection
    {
        return Item::query()
            ->with(['category', 'supplier'])
            ->whereColumn('stok_sekarang', '<=', 'stok_minimum')
            ->orderBy('stok_sekarang')
            ->orderBy('nama_item')
            ->orderBy('id_item')
            ->get();
    }

    public function count(): int
    {
        return Item::query()
            ->whereColumn('stok_sekarang', '<=', 'stok_minimum')
            ->count();
    }
}
