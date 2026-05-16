<?php

namespace App\Providers;

use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Observers\InvoiceObserver;
use App\Observers\PaymentReceiptObserver;
use App\Services\ExchangeRateProviders\FrankfurterHistoricalExchangeRateProvider;
use App\Services\ExchangeRateProviders\HistoricalExchangeRateProvider;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HistoricalExchangeRateProvider::class, function () {
            return match (config('services.exchange_rates.provider', 'frankfurter')) {
                'frankfurter' => new FrankfurterHistoricalExchangeRateProvider(),
                default => new FrankfurterHistoricalExchangeRateProvider(),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Invoice::observe(InvoiceObserver::class);
        PaymentReceipt::observe(PaymentReceiptObserver::class);

        Vite::prefetch(concurrency: 3);
    }
}
