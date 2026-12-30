<?php

namespace App\Modules\CRM\Actions;

use App\Modules\CRM\Contracts\CustomerLoyaltyContract;
use App\Modules\CRM\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddMemberPointsAction implements CustomerLoyaltyContract
{
    public const int POINTS_DIVISOR = 10000;

    public function calculateEarnedPoints(float $totalBayar): int
    {
        if ($totalBayar <= 0) {
            return 0;
        }

        return intdiv((int) floor($totalBayar), self::POINTS_DIVISOR);
    }

    public function awardFromTransaction(Customer $customer, float $totalBayar): int
    {
        if (! $customer->isMember()) {
            return 0;
        }

        $earnedPoints = $this->calculateEarnedPoints($totalBayar);

        if ($earnedPoints <= 0) {
            return 0;
        }

        DB::transaction(function () use ($customer, $earnedPoints): void {
            /** @var Customer $locked */
            $locked = Customer::query()
                ->whereKey($customer->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->poin_member += $earnedPoints;
            $locked->save();
        });

        $customer->refresh();

        return $earnedPoints;
    }

    public function adjustPoints(Customer $customer, string $operation, int $points): Customer
    {
        if (! $customer->isMember()) {
            throw ValidationException::withMessages([
                'customer' => ['Hanya pelanggan member yang dapat mengelola poin loyalitas.'],
            ]);
        }

        if ($points <= 0) {
            throw ValidationException::withMessages([
                'points' => ['Jumlah poin harus lebih dari 0.'],
            ]);
        }

        return DB::transaction(function () use ($customer, $operation, $points): Customer {
            /** @var Customer $locked */
            $locked = Customer::query()
                ->whereKey($customer->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            match ($operation) {
                'add', 'earn' => $locked->poin_member += $points,
                'redeem' => $this->redeemPoints($locked, $points),
                default => throw ValidationException::withMessages([
                    'operation' => ['Operasi poin tidak valid. Gunakan earn, add, atau redeem.'],
                ]),
            };

            $locked->save();

            return $locked->refresh();
        });
    }

    private function redeemPoints(Customer $customer, int $points): void
    {
        if ($customer->poin_member < $points) {
            throw ValidationException::withMessages([
                'points' => ["Poin member tidak mencukupi. Sisa poin saat ini: {$customer->poin_member}."],
            ]);
        }

        $customer->poin_member -= $points;
    }
}
