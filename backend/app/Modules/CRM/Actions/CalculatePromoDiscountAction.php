<?php

namespace App\Modules\CRM\Actions;

use App\Modules\CRM\Contracts\PromotionContract;
use App\Modules\CRM\DTOs\PromoCalculationResult;
use App\Modules\CRM\Enums\DiscountType;
use App\Modules\CRM\Enums\PromotionStatus;
use App\Modules\CRM\Enums\PromotionTarget;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class CalculatePromoDiscountAction implements PromotionContract
{
    public function calculate(
        Promotion|string|int $promotionIdentifier,
        float $totalBelanja,
        ?Customer $customer = null,
        ?CarbonInterface $date = null,
    ): PromoCalculationResult {
        $safeTotal = max(0.0, $totalBelanja);
        $promotion = $this->resolvePromotion($promotionIdentifier);

        if ($promotion === null) {
            return new PromoCalculationResult(
                eligible: false,
                promotion: null,
                totalBelanja: $safeTotal,
                discountAmount: 0.0,
                totalAfterDiscount: $safeTotal,
                reason: 'Promo tidak ditemukan.',
            );
        }

        if ($promotion->status !== PromotionStatus::Aktif->value) {
            return $this->ineligible($promotion, $safeTotal, 'Promo tidak sedang aktif.');
        }

        $checkDate = ($date ?? now())->toDateString();

        if ($checkDate < $promotion->tanggal_mulai->toDateString()) {
            return $this->ineligible($promotion, $safeTotal, 'Promo belum memasuki periode berlaku.');
        }

        if ($checkDate > $promotion->tanggal_selesai->toDateString()) {
            return $this->ineligible($promotion, $safeTotal, 'Promo sudah melewati masa berlaku.');
        }

        if ($promotion->target_pelanggan === PromotionTarget::Member->value) {
            if ($customer === null || ! $customer->isMember()) {
                return $this->ineligible($promotion, $safeTotal, 'Promo ini hanya berlaku untuk pelanggan member.');
            }
        }

        $minBelanja = (float) $promotion->min_belanja;

        if ($safeTotal < $minBelanja) {
            $formattedMin = number_format($minBelanja, 0, ',', '.');

            return $this->ineligible(
                $promotion,
                $safeTotal,
                "Minimal belanja untuk promo ini adalah Rp {$formattedMin}.",
            );
        }

        $rawDiscount = $promotion->tipe_diskon === DiscountType::Persen->value
            ? round($safeTotal * ((float) $promotion->nilai_diskon / 100), 2)
            : (float) $promotion->nilai_diskon;

        $discountAmount = round(min(max(0.0, $rawDiscount), $safeTotal), 2);
        $totalAfterDiscount = round(max(0.0, $safeTotal - $discountAmount), 2);

        return new PromoCalculationResult(
            eligible: true,
            promotion: $promotion,
            totalBelanja: $safeTotal,
            discountAmount: $discountAmount,
            totalAfterDiscount: $totalAfterDiscount,
            reason: null,
        );
    }

    /**
     * @return Collection<int, PromoCalculationResult>
     */
    public function getEligiblePromotions(
        float $totalBelanja,
        ?Customer $customer = null,
        ?CarbonInterface $date = null,
    ): Collection {
        return Promotion::query()
            ->activeOn($date)
            ->get()
            ->map(fn (Promotion $promotion): PromoCalculationResult => $this->calculate(
                $promotion,
                $totalBelanja,
                $customer,
                $date,
            ))
            ->filter(fn (PromoCalculationResult $result): bool => $result->eligible)
            ->sortByDesc(fn (PromoCalculationResult $result): float => $result->discountAmount)
            ->values();
    }

    private function resolvePromotion(Promotion|string|int $identifier): ?Promotion
    {
        if ($identifier instanceof Promotion) {
            return $identifier;
        }

        if (is_int($identifier)) {
            return Promotion::query()->find($identifier);
        }

        $normalized = strtoupper(trim($identifier));

        if ($normalized === '') {
            return null;
        }

        return Promotion::query()
            ->whereRaw('UPPER(kode_promo) = ?', [$normalized])
            ->first();
    }

    private function ineligible(Promotion $promotion, float $totalBelanja, string $reason): PromoCalculationResult
    {
        return new PromoCalculationResult(
            eligible: false,
            promotion: $promotion,
            totalBelanja: $totalBelanja,
            discountAmount: 0.0,
            totalAfterDiscount: $totalBelanja,
            reason: $reason,
        );
    }
}
