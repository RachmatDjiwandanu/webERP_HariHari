<?php

namespace App\Modules\SCM\Http\Resources;

use App\Modules\SCM\Models\Supplier;
use App\Shared\Enums\ActiveStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Supplier
 */
class SupplierResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;

        return [
            'id_supplier' => $this->id_supplier,
            'kode_supplier' => $this->kode_supplier,
            'nama_supplier' => $this->nama_supplier,
            'kontak_person' => $this->kontak_person,
            'no_telepon' => $this->no_telepon,
            'email' => $this->email,
            'alamat' => $this->alamat,
            'status' => $status instanceof ActiveStatus ? $status->value : $status,
            'total_transaksi' => (int) ($this->orders_count ?? 0),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
