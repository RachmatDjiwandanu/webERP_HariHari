<?php

namespace App\Modules\CRM\Http\Resources;

use App\Modules\CRM\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class CustomerResource extends JsonResource
{
    /**
     * @var array{total_transaksi: int, total_belanja: float}|null
     */
    private ?array $summary = null;

    /**
     * @param  array{total_transaksi: int, total_belanja: float}  $summary
     */
    public function withSummary(array $summary): static
    {
        $this->summary = $summary;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id_customer' => $this->id_customer,
            'kode_customer' => $this->kode_customer,
            'nama_customer' => $this->nama_customer,
            'no_telepon' => $this->no_telepon,
            'email' => $this->email,
            'alamat' => $this->alamat,
            'tipe_pelanggan' => $this->tipe_pelanggan,
            'poin_member' => $this->poin_member,
            'tanggal_daftar' => $this->tanggal_daftar?->toDateString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];

        if ($this->summary !== null) {
            $data['summary'] = $this->summary;
        }

        return $data;
    }
}
