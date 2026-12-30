<?php

namespace App\Modules\CRM\Providers;

use App\Modules\CRM\Actions\AddMemberPointsAction;
use App\Modules\CRM\Actions\CalculatePromoDiscountAction;
use App\Modules\CRM\Contracts\CustomerLoyaltyContract;
use App\Modules\CRM\Contracts\PromotionContract;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CrmServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PromotionContract::class, CalculatePromoDiscountAction::class);
        $this->app->bind(CustomerLoyaltyContract::class, AddMemberPointsAction::class);
    }

    public function boot(): void
    {
        Route::middleware('api')
            ->prefix('api/v1/crm')
            ->group(base_path('routes/crm.php'));
    }
}
