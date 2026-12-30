<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Item
 */
class ItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_item' => $this->id_item,
            'kode_barcode' => $this->kode_barcode,
            'nama_item' => $this->nama_item,
            'id_kategori' => $this->id_kategori,
            'id_supplier' => $this->id_supplier,
            'satuan' => $this->satuan,
            'harga_beli' => (float) $this->harga_beli,
            'harga_jual' => (float) $this->harga_jual,
            'stok_awal' => (int) $this->stok_awal,
            'stok_sekarang' => (int) $this->stok_sekarang,
            'stok_minimum' => (int) $this->stok_minimum,
            'stok_menipis' => (int) $this->stok_sekarang <= (int) $this->stok_minimum,
            'kategori' => $this->whenLoaded('category', fn (): array => [
                'id_kategori' => $this->category->id_kategori,
                'nama_kategori' => $this->category->nama_kategori,
            ]),
            'supplier' => $this->whenLoaded('supplier', fn (): array => [
                'id_supplier' => $this->supplier->id_supplier,
                'kode_supplier' => $this->supplier->kode_supplier,
                'nama_supplier' => $this->supplier->nama_supplier,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
