<?php

namespace App\Support;

use Carbon\Carbon;

class DocumentTotals
{
    public static function normalizeItems(array $items): array
    {
        return collect($items)
            ->filter(fn ($item) => filled($item['item_name'] ?? null))
            ->map(function ($item) {
                $quantity = round((float) ($item['quantity'] ?? 0), 2);
                $unitPrice = round((float) ($item['unit_price'] ?? 0), 2);

                return [
                    'item_name' => trim((string) ($item['item_name'] ?? '')),
                    'description' => filled($item['description'] ?? null)
                        ? trim((string) $item['description'])
                        : null,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total' => round($quantity * $unitPrice, 2),
                ];
            })
            ->values()
            ->all();
    }

    public static function totals(array $items, float $discount = 0, float $tax = 0): array
    {
        $subtotal = round((float) collect($items)->sum('total'), 2);
        $discount = round(max($discount, 0), 2);
        $tax = round(max($tax, 0), 2);
        $total = round(max($subtotal - $discount + $tax, 0), 2);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'total' => $total,
        ];
    }

    public static function dueAmount(float $total, float $paidAmount): float
    {
        return round(max($total - $paidAmount, 0), 2);
    }

    public static function quotationStatus(?string $validUntil, string $requestedStatus): string
    {
        if (in_array($requestedStatus, ['accepted', 'rejected', 'expired'], true)) {
            return $requestedStatus;
        }

        if ($validUntil && Carbon::parse($validUntil)->lt(Carbon::today())) {
            return 'expired';
        }

        return $requestedStatus;
    }

    public static function invoiceStatus(float $total, float $paidAmount, ?string $dueDate, ?string $requestedStatus = null): string
    {
        if ($requestedStatus === 'cancelled') {
            return 'cancelled';
        }

        if ($requestedStatus === 'draft') {
            return 'draft';
        }

        if ($total > 0 && $paidAmount >= $total) {
            return 'paid';
        }

        if ($paidAmount > 0) {
            return 'partially_paid';
        }

        if ($dueDate && Carbon::parse($dueDate)->lt(Carbon::today())) {
            return 'overdue';
        }

        return 'issued';
    }

    public static function claimStatus(?string $dueDate, ?string $requestedStatus = null): string
    {
        if ($requestedStatus === 'cancelled') {
            return 'cancelled';
        }

        if (in_array($requestedStatus, ['draft', 'invoiced', 'partially_paid', 'paid'], true)) {
            return $requestedStatus;
        }

        if ($dueDate && Carbon::parse($dueDate)->lt(Carbon::today())) {
            return 'overdue';
        }

        return 'due';
    }
}
