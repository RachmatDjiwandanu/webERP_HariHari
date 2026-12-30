<?php

namespace App\Modules\CRM\Http\Resources;

use App\Modules\CRM\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Promotion
 */
class PromotionResource extends JsonResource
{
    private ?int $usageCount = null;

    public function withUsageCount(int $usageCount): static
    {
        $this->usageCount = $usageCount;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id_promotion' => $this->id_promotion,
            'kode_promo' => $this->kode_promo,
            'nama_promo' => $this->nama_promo,
            'tipe_diskon' => $this->tipe_diskon,
            'nilai_diskon' => round((float) $this->nilai_diskon, 2),
            'min_belanja' => round((float) $this->min_belanja, 2),
            'target_pelanggan' => $this->target_pelanggan,
            'tanggal_mulai' => $this->tanggal_mulai?->toDateString(),
            'tanggal_selesai' => $this->tanggal_selesai?->toDateString(),
            'status' => $this->status,
            'is_currently_active' => $this->isActiveOn(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];

        if ($this->usageCount !== null) {
            $data['usage_count'] = $this->usageCount;
        }

        return $data;
    }
}
