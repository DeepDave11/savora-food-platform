<?php

namespace App\Providers;

use App\Models\PromoCode;
use App\Models\StoreSetting;
use App\Services\CartService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function ($view): void {
            if (! array_key_exists('storeSettings', $view->getData())) {
                $view->with('storeSettings', StoreSetting::allCached());
            }
        });

        View::composer('layouts.app', function ($view): void {
            if (! array_key_exists('cartSummary', $view->getData())) {
                $view->with('cartSummary', app(CartService::class)->summary());
            }

            if (! array_key_exists('activePromoCodes', $view->getData())) {
                $promos = collect();
                try {
                    if (Schema::hasTable('promo_codes')) {
                        $promos = PromoCode::where('is_active', true)->orderBy('code')->get(['code', 'description']);
                    }
                } catch (\Throwable) {
                    $promos = collect();
                }
                $view->with('activePromoCodes', $promos);
            }
        });
    }
}
