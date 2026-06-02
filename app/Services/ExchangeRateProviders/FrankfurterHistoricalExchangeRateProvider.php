<?php

namespace App\Services\ExchangeRateProviders;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;

class FrankfurterHistoricalExchangeRateProvider implements HistoricalExchangeRateProvider
{
    public function name(): string
    {
        return 'frankfurter';
    }

    public function fetchRate(string $sourceCurrency, string $targetCurrency, CarbonInterface $requestedDate): ?array
    {
        $sourceCurrency = strtoupper($sourceCurrency);
        $targetCurrency = strtoupper($targetCurrency);

        if ($sourceCurrency === $targetCurrency) {
            return [
                'rate' => 1.0,
                'effective_date' => Carbon::parse($requestedDate)->startOfDay(),
                'provider' => $this->providerLabel(),
            ];
        }

        $lookbackDays = max((int) config('services.exchange_rates.lookback_days', 7), 1);
        $requestDate = Carbon::parse($requestedDate)->startOfDay();
        $response = Http::baseUrl(rtrim((string) config('services.exchange_rates.api_url', 'https://api.frankfurter.dev/v2'), '/'))
            ->acceptJson()
            ->timeout((int) config('services.exchange_rates.timeout', 10))
            ->retry(2, 250)
            ->when(
                filled(config('services.exchange_rates.api_key')),
                fn ($request) => $request->withToken((string) config('services.exchange_rates.api_key')),
            )
            ->get('/rates', array_filter([
                'from' => $requestDate->copy()->subDays($lookbackDays)->toDateString(),
                'to' => $requestDate->toDateString(),
                'base' => $sourceCurrency,
                'quotes' => $targetCurrency,
                'providers' => config('services.exchange_rates.provider_filter'),
            ], fn ($value) => filled($value)));

        $response->throw();

        $rows = collect($response->json())
            ->filter(fn ($row) => isset($row['rate'], $row['date']))
            ->sortBy('date')
            ->values();

        if ($rows->isEmpty()) {
            return null;
        }

        $selected = $rows->last();

        return [
            'rate' => round((float) $selected['rate'], 8),
            'effective_date' => Carbon::parse((string) $selected['date'])->startOfDay(),
            'provider' => $this->providerLabel(),
        ];
    }

    private function providerLabel(): string
    {
        $providerFilter = trim((string) config('services.exchange_rates.provider_filter', ''));

        return $providerFilter !== ''
            ? sprintf('%s:%s', $this->name(), $providerFilter)
            : $this->name();
    }
}
