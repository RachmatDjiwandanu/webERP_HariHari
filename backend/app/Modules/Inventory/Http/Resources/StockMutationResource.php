<?php

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Models\StockMutation;
use App\Shared\Enums\MutationType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StockMutation
 */
class StockMutationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = $this->jenis_mutasi;

        return [
            'id_mutasi' => $this->id_mutasi,
            'id_item' => $this->id_item,
            'jenis_mutasi' => $type instanceof MutationType ? $type->value : $type,
            'no_referensi' => $this->no_referensi,
            'stok_awal' => (int) $this->stok_awal,
            'qty' => (int) $this->qty,
            'stok_akhir' => (int) $this->stok_akhir,
            'tanggal_mutasi' => $this->tanggal_mutasi?->toIso8601String(),
            'keterangan' => $this->keterangan,
            'item' => $this->whenLoaded('item', fn (): array => [
                'id_item' => $this->item->id_item,
                'kode_barcode' => $this->item->kode_barcode,
                'nama_item' => $this->item->nama_item,
                'satuan' => $this->item->satuan,
            ]),
        ];
    }
}
