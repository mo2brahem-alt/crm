<?php

namespace App\Support;

use Illuminate\Support\Collection;

class ProjectMetrics
{
    public static function financials(float|int|string|null $price, float|int|string|null $cost): array
    {
        $priceValue = round((float) ($price ?? 0), 2);
        $costValue = round((float) ($cost ?? 0), 2);
        $profit = round($priceValue - $costValue, 2);
        $profitPercentage = $priceValue > 0
            ? round(($profit / $priceValue) * 100, 2)
            : 0;

        return [
            'price' => $priceValue,
            'cost' => $costValue,
            'profit' => $profit,
            'profit_percentage' => $profitPercentage,
        ];
    }

    public static function progress(Collection $stages): int
    {
        if ($stages->isEmpty()) {
            return 0;
        }

        return (int) round(
            $stages->avg(fn ($stage) => (int) ($stage->progress_percentage ?? 0)),
        );
    }
}
