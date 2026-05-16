<?php

namespace Tests\Unit;

use App\Models\ExchangeRate;
use App\Services\CurrencyConversionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyConversionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_caches_historical_rates_and_reuses_them(): void
    {
        Config::set('services.exchange_rates.api_url', 'https://api.frankfurter.dev/v2');
        Config::set('services.exchange_rates.lookback_days', 7);

        Http::fake([
            'https://api.frankfurter.dev/v2/rates*' => Http::response([
                ['date' => '2026-04-02', 'base' => 'SAR', 'quote' => 'EGP', 'rate' => 14.3857],
            ]),
        ]);

        $service = app(CurrencyConversionService::class);

        $first = $service->convertToEgp(2500, 'SAR', Carbon::parse('2026-04-02'));
        $second = $service->convertToEgp(2500, 'SAR', Carbon::parse('2026-04-02'));

        $this->assertSame(35964.25, $first['converted_amount']);
        $this->assertSame('2026-04-02', $first['effective_date']);
        $this->assertSame($first['converted_amount'], $second['converted_amount']);
        $this->assertDatabaseCount('exchange_rates', 1);
        Http::assertSentCount(1);
    }

    public function test_it_uses_the_nearest_previous_rate_when_exact_day_is_missing(): void
    {
        Config::set('services.exchange_rates.api_url', 'https://api.frankfurter.dev/v2');
        Config::set('services.exchange_rates.lookback_days', 7);

        Http::fake([
            'https://api.frankfurter.dev/v2/rates*' => Http::response([
                ['date' => '2026-04-04', 'base' => 'SAR', 'quote' => 'EGP', 'rate' => 14.4500],
            ]),
        ]);

        $service = app(CurrencyConversionService::class);
        $conversion = $service->convertToEgp(1000, 'SAR', '2026-04-05');

        $this->assertSame(14450.0, $conversion['converted_amount']);
        $this->assertSame('2026-04-05', $conversion['requested_date']);
        $this->assertSame('2026-04-04', $conversion['effective_date']);

        $storedRate = ExchangeRate::query()->firstOrFail();
        $this->assertSame('2026-04-05', $storedRate->rate_date?->toDateString());
        $this->assertSame('2026-04-04', $storedRate->effective_rate_date?->toDateString());
    }
}
