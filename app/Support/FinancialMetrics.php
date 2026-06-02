<?php

namespace App\Support;

class FinancialMetrics
{
    public static function fromSellingPrice(float|int|string|null $sellingPrice, float|int|string|null $cost): array
    {
        $sellingPriceValue = round((float) ($sellingPrice ?? 0), 2);
        $costValue = round((float) ($cost ?? 0), 2);
        $profit = round($sellingPriceValue - $costValue, 2);
        $profitPercentage = $sellingPriceValue > 0
            ? round(($profit / $sellingPriceValue) * 100, 2)
            : 0;

        return [
            'selling_price' => $sellingPriceValue,
            'cost' => $costValue,
            'profit' => $profit,
            'profit_percentage' => $profitPercentage,
        ];
    }
}
