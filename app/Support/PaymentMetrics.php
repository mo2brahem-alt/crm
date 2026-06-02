<?php

namespace App\Support;

use App\Models\ProjectPayment;
use Carbon\Carbon;

class PaymentMetrics
{
    public static function percentage(float $amount, float $projectValue, ?float $percentage = null): ?float
    {
        if ($percentage !== null) {
            return round($percentage, 2);
        }

        if ($projectValue <= 0) {
            return null;
        }

        return round(($amount / $projectValue) * 100, 2);
    }

    public static function remaining(float $amount, float $paidAmount): float
    {
        return round(max($amount - $paidAmount, 0), 2);
    }

    public static function status(float $amount, float $paidAmount, ?string $dueDate, ?string $requestedStatus = null): string
    {
        if ($requestedStatus === 'cancelled') {
            return 'cancelled';
        }

        if ($amount > 0 && $paidAmount >= $amount) {
            return 'paid';
        }

        if ($paidAmount > 0) {
            return 'partially_paid';
        }

        if (! $dueDate) {
            return 'not_due';
        }

        $today = Carbon::today();
        $due = Carbon::parse($dueDate);

        if ($due->lt($today)) {
            return 'overdue';
        }

        if ($due->isSameDay($today) || $due->lte($today)) {
            return 'due';
        }

        return 'not_due';
    }

    public static function sync(ProjectPayment $payment): void
    {
        $payment->loadMissing('receipts');

        $paidAmount = round((float) $payment->receipts->sum('amount_received'), 2);
        $remaining = self::remaining((float) $payment->amount, $paidAmount);
        $latestReceiptDate = $payment->receipts
            ->sortByDesc(fn ($receipt) => $receipt->receipt_date?->toDateString())
            ->first()?->receipt_date;

        $payment->forceFill([
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remaining,
            'paid_date' => $paidAmount > 0 ? optional($latestReceiptDate)->toDateString() : null,
            'status' => self::status(
                (float) $payment->amount,
                $paidAmount,
                $payment->due_date?->toDateString(),
                $payment->status === 'cancelled' ? 'cancelled' : null,
            ),
        ])->save();
    }
}
