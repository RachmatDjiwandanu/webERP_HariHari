<?php

namespace App\Modules\CRM\Contracts;

use App\Modules\CRM\Models\Customer;

interface CustomerLoyaltyContract
{
    public function calculateEarnedPoints(float $totalBayar): int;

    public function awardFromTransaction(Customer $customer, float $totalBayar): int;

    public function adjustPoints(Customer $customer, string $operation, int $points): Customer;
}
