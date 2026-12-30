<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryContract;
use App\Modules\Inventory\Models\Item;
use App\Shared\Enums\MutationType;
use Illuminate\Support\Facades\DB;

class CreateItemAction
{
    public function __construct(private InventoryContract $inventory) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Item
    {
        return DB::transaction(function () use ($data): Item {
            $stokAwal = max(0, (int) ($data['stok_awal'] ?? 0));

            $item = Item::query()->create([
                'kode_barcode' => trim((string) $data['kode_barcode']),
                'nama_item' => trim((string) $data['nama_item']),
                'id_kategori' => (int) $data['id_kategori'],
                'id_supplier' => (int) $data['id_supplier'],
                'satuan' => trim((string) $data['satuan']),
                'harga_beli' => (float) $data['harga_beli'],
                'harga_jual' => (float) $data['harga_jual'],
                'stok_awal' => $stokAwal,
                'stok_sekarang' => 0,
                'stok_minimum' => (int) ($data['stok_minimum'] ?? 5),
            ]);

            if ($stokAwal > 0) {
                $this->inventory->recordMutation(
                    $item->id_item,
                    MutationType::Masuk,
                    $stokAwal,
                    'STOK-AWAL',
                    'Stok awal saat barang dibuat.',
                );
            }

            return $item->refresh()->load(['category', 'supplier']);
        });
    }
}
