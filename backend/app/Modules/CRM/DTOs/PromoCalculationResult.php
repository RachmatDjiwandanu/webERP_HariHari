<?php

namespace App\Modules\CRM\DTOs;

use App\Modules\CRM\Models\Promotion;

readonly class PromoCalculationResult
{
    public function __construct(
        public bool $eligible,
        public ?Promotion $promotion,
        public float $totalBelanja,
        public float $discountAmount,
        public float $totalAfterDiscount,
        public ?string $reason = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'eligible' => $this->eligible,
            'promotion' => $this->promotion ? [
                'id_promotion' => $this->promotion->id_promotion,
                'kode_promo' => $this->promotion->kode_promo,
                'nama_promo' => $this->promotion->nama_promo,
                'tipe_diskon' => $this->promotion->tipe_diskon,
                'nilai_diskon' => (float) $this->promotion->nilai_diskon,
                'min_belanja' => (float) $this->promotion->min_belanja,
                'target_pelanggan' => $this->promotion->target_pelanggan,
            ] : null,
            'total_belanja' => round($this->totalBelanja, 2),
            'diskon' => round($this->discountAmount, 2),
            'total_setelah_diskon' => round($this->totalAfterDiscount, 2),
            'alasan' => $this->reason,
        ];
    }
}
