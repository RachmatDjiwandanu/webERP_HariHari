<?php

namespace App\Modules\CRM\Contracts;

use App\Modules\CRM\DTOs\PromoCalculationResult;
use App\Modules\CRM\Models\Customer;
use App\Modules\CRM\Models\Promotion;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

interface PromotionContract
{
    public function calculate(
        Promotion|string|int $promotionIdentifier,
        float $totalBelanja,
        ?Customer $customer = null,
        ?CarbonInterface $date = null,
    ): PromoCalculationResult;

    /**
     * @return Collection<int, PromoCalculationResult>
     */
    public function getEligiblePromotions(
        float $totalBelanja,
        ?Customer $customer = null,
        ?CarbonInterface $date = null,
    ): Collection;
}
