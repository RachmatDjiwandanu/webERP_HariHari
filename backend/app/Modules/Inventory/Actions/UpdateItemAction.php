<?php

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Models\Item;

class UpdateItemAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Item $item, array $data): Item
    {
        $item->update([
            'kode_barcode' => trim((string) $data['kode_barcode']),
            'nama_item' => trim((string) $data['nama_item']),
            'id_kategori' => (int) $data['id_kategori'],
            'id_supplier' => (int) $data['id_supplier'],
            'satuan' => trim((string) $data['satuan']),
            'harga_beli' => (float) $data['harga_beli'],
            'harga_jual' => (float) $data['harga_jual'],
            'stok_minimum' => (int) ($data['stok_minimum'] ?? 5),
        ]);

        return $item->refresh()->load(['category', 'supplier']);
    }
}
