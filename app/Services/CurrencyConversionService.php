<?php

namespace App\Services;

use App\Models\ExchangeRate;
use App\Services\ExchangeRateProviders\HistoricalExchangeRateProvider;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use RuntimeException;

class CurrencyConversionService
{
    private array $runtimeRates = [];

    public function __construct(
        private readonly HistoricalExchangeRateProvider $provider,
    ) {
    }

    public function providerName(): string
    {
        return $this->provider->name();
    }

    /**
     * @return array{
     *     original_amount: float,
     *     converted_amount: float,
     *     source_currency: string,
     *     target_currency: string,
     *     requested_date: string,
     *     effective_date: string,
     *     rate: float,
     *     provider: string,
     *     from_cache: bool
     * }
     */
    public function convertToEgp(float $amount, ?string $sourceCurrency, CarbonInterface|string|null $date = null): array
    {
        return $this->convert(
            amount: $amount,
            sourceCurrency: $sourceCurrency ?: 'EGP',
            targetCurrency: strtoupper((string) config('services.exchange_rates.base', 'EGP')),
            date: $date,
        );
    }

    /**
     * @return array{
     *     original_amount: float,
     *     converted_amount: float,
     *     source_currency: string,
     *     target_currency: string,
     *     requested_date: string,
     *     effective_date: string,
     *     rate: float,
     *     provider: string,
     *     from_cache: bool
     * }
     */
    public function convert(float $amount, string $sourceCurrency, string $targetCurrency, CarbonInterface|string|null $date = null): array
    {
        $sourceCurrency = strtoupper(trim($sourceCurrency));
        $targetCurrency = strtoupper(trim($targetCurrency));
        $requestedDate = $this->normalizeDate($date);

        if ($amount === 0.0 || $sourceCurrency === $targetCurrency) {
            return [
                'original_amount' => round($amount, 2),
                'converted_amount' => round($amount, 2),
                'source_currency' => $sourceCurrency,
                'target_currency' => $targetCurrency,
                'requested_date' => $requestedDate->toDateString(),
                'effective_date' => $requestedDate->toDateString(),
                'rate' => 1.0,
                'provider' => 'native',
                'from_cache' => true,
            ];
        }

        $rateRecord = $this->resolveRateRecord($sourceCurrency, $targetCurrency, $requestedDate);

        return [
            'original_amount' => round($amount, 2),
            'converted_amount' => round($amount * (float) $rateRecord->rate, 2),
            'source_currency' => $sourceCurrency,
            'target_currency' => $targetCurrency,
            'requested_date' => $requestedDate->toDateString(),
            'effective_date' => $rateRecord->effective_rate_date?->toDateString() ?? $requestedDate->toDateString(),
            'rate' => (float) $rateRecord->rate,
            'provider' => $rateRecord->provider,
            'from_cache' => $rateRecord->wasRecentlyCreated === false,
        ];
    }

    private function resolveRateRecord(string $sourceCurrency, string $targetCurrency, CarbonInterface $requestedDate): ExchangeRate
    {
        $cacheKey = implode('|', [$sourceCurrency, $targetCurrency, $requestedDate->toDateString()]);

        if (array_key_exists($cacheKey, $this->runtimeRates)) {
            return $this->runtimeRates[$cacheKey];
        }

        $providerName = $this->provider->name();

        $cachedRate = ExchangeRate::query()
            ->whereDate('rate_date', $requestedDate->toDateString())
            ->where('source_currency', $sourceCurrency)
            ->where('target_currency', $targetCurrency)
            ->where('provider', 'like', $providerName.'%')
            ->orderByDesc('effective_rate_date')
            ->first();

        if ($cachedRate) {
            return $this->runtimeRates[$cacheKey] = $cachedRate;
        }

        $providerResult = $this->provider->fetchRate($sourceCurrency, $targetCurrency, $requestedDate);

        if (! $providerResult) {
            $fallbackRate = ExchangeRate::query()
                ->where('source_currency', $sourceCurrency)
                ->where('target_currency', $targetCurrency)
                ->where('provider', 'like', $providerName.'%')
                ->whereDate('effective_rate_date', '<=', $requestedDate->toDateString())
                ->orderByDesc('effective_rate_date')
                ->first();

            if ($fallbackRate) {
                $clonedRate = ExchangeRate::query()->updateOrCreate(
                    [
                        'rate_date' => $requestedDate->toDateString(),
                        'source_currency' => $sourceCurrency,
                        'target_currency' => $targetCurrency,
                        'provider' => $fallbackRate->provider,
                    ],
                    [
                        'effective_rate_date' => $fallbackRate->effective_rate_date?->toDateString() ?? $requestedDate->toDateString(),
                        'rate' => $fallbackRate->rate,
                        'fetched_at' => now(),
                    ],
                );

                return $this->runtimeRates[$cacheKey] = $clonedRate;
            }

            throw new RuntimeException(sprintf(
                'تعذر العثور على سعر صرف للعملة %s مقابل %s بتاريخ %s.',
                $sourceCurrency,
                $targetCurrency,
                $requestedDate->toDateString(),
            ));
        }

        $storedRate = ExchangeRate::query()->updateOrCreate(
            [
                'rate_date' => $requestedDate->toDateString(),
                'source_currency' => $sourceCurrency,
                'target_currency' => $targetCurrency,
                'provider' => $providerResult['provider'],
            ],
            [
                'effective_rate_date' => Carbon::parse($providerResult['effective_date'])->toDateString(),
                'rate' => $providerResult['rate'],
                'fetched_at' => now(),
            ],
        );

        return $this->runtimeRates[$cacheKey] = $storedRate;
    }

    private function normalizeDate(CarbonInterface|string|null $date): CarbonInterface
    {
        if ($date instanceof CarbonInterface) {
            return $date->copy()->startOfDay();
        }

        return Carbon::parse($date ?: now())->startOfDay();
    }
}
