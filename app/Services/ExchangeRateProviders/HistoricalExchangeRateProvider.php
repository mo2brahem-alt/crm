<?php

namespace App\Services\ExchangeRateProviders;

use Carbon\CarbonInterface;

interface HistoricalExchangeRateProvider
{
    public function name(): string;

    /**
     * @return array{rate: float, effective_date: \Carbon\CarbonInterface, provider: string}|null
     */
    public function fetchRate(string $sourceCurrency, string $targetCurrency, CarbonInterface $requestedDate): ?array;
}
