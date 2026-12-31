<?php

namespace App\Providers;

use App\Modules\Inventory\Actions\RecordStockMutationAction;
use App\Modules\Inventory\Contracts\InventoryContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InventoryContract::class, RecordStockMutationAction::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $loginInput = $request->input('login', '');
            $login = Str::lower(trim(is_string($loginInput) ? $loginInput : ''));

            return Limit::perMinute(5)
                ->by(Str::transliterate($login.'|'.$request->ip()))
                ->response(function (Request $request, array $headers): JsonResponse {
                    return response()->json([
                        'message' => 'Terlalu banyak percobaan. Silakan coba lagi dalam beberapa saat.',
                    ], 429, $headers);
                });
        });

        RateLimiter::for('reports-export', function (Request $request): Limit {
            $identifier = $request->user('sanctum')?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(60)
                ->by('reports-export|'.$identifier)
                ->response(function (Request $request, array $headers): JsonResponse {
                    return response()->json([
                        'message' => 'Batas ekspor laporan tercapai. Silakan coba lagi dalam beberapa saat.',
                    ], 429, $headers);
                });
        });
    }
}
