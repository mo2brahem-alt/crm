<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\ProjectPayment;
use App\Support\DocumentTotals;
use App\Support\ErpOptions;

class ClaimSettlementService
{
    public function summarize(Claim $claim): array
    {
        $claim->loadMissing([
            'companyAccount',
            'invoices.receipts',
            'projectPayments.receipts',
            'invoiceBySchedule.receipts',
        ]);

        $total = round((float) $claim->total, 2);
        $payments = $claim->projectPayments;
        $activeInvoices = $claim->invoices
            ->filter(fn (Invoice $invoice) => ! in_array($invoice->status, ['cancelled', 'void'], true));

        if ($activeInvoices->isEmpty() && $claim->invoiceBySchedule && ! in_array($claim->invoiceBySchedule->status, ['cancelled', 'void'], true)) {
            $activeInvoices = collect([$claim->invoiceBySchedule]);
        }

        $collected = 0.0;
        $remaining = $total;
        $source = 'claim';
        $receiptsCount = 0;

        if ($activeInvoices->isNotEmpty()) {
            $collected = round(min($activeInvoices->sum(fn (Invoice $invoice) => app(ClaimInvoiceSyncService::class)->invoicePaidAmount($invoice)), $total), 2);
            $remaining = round(max($total - $collected, 0), 2);
            $source = 'invoice';
            $receiptsCount = (int) $activeInvoices->sum(fn (Invoice $invoice) => $invoice->receipts->count());
        } elseif ($payments->isNotEmpty()) {
            $collected = round((float) $payments->sum('paid_amount'), 2);
            $remaining = round(max($total - $collected, 0), 2);
            $source = 'project_payments';
            $receiptsCount = (int) $payments->sum(fn (ProjectPayment $payment) => $payment->receipts->count());
        }

        $status = $this->resolveStatus($claim, $collected, $remaining, $activeInvoices->isNotEmpty());

        return [
            'total' => $total,
            'collected_amount' => $collected,
            'remaining_amount' => $remaining,
            'status' => $status,
            'status_label' => ErpOptions::labels('claim_statuses')[$status] ?? $status,
            'linked_payments_count' => $payments->count(),
            'linked_receipts_count' => $receiptsCount,
            'settlement_source' => $source,
            'company_account_id' => $claim->company_account_id,
        ];
    }

    public function sync(Claim $claim): void
    {
        $summary = $this->summarize($claim);
        $updates = [
            'paid_amount' => $summary['collected_amount'],
            'remaining_amount' => $summary['remaining_amount'],
            'status' => $summary['status'],
        ];

        if (
            round((float) $claim->paid_amount, 2) !== $updates['paid_amount']
            || round((float) $claim->remaining_amount, 2) !== $updates['remaining_amount']
            || $claim->status !== $updates['status']
        ) {
            $claim->forceFill($updates)->saveQuietly();
        }

        $invoices = $claim->invoices()->get();

        if ($invoices->isEmpty() && $claim->contract_payment_schedule_id) {
            $invoices = Invoice::query()
                ->where('contract_payment_schedule_id', $claim->contract_payment_schedule_id)
                ->get();
        }

        foreach ($invoices as $invoice) {
            $this->syncInvoice($invoice);
        }
    }

    public function syncFromPayment(?ProjectPayment $payment, ?int $previousClaimId = null): void
    {
        if ($previousClaimId) {
            $previousClaim = Claim::query()->find($previousClaimId);

            if ($previousClaim) {
                $this->sync($previousClaim);
            }
        }

        if ($payment?->claim) {
            $this->sync($payment->claim);
        }
    }

    public function summarizeInvoice(Invoice $invoice): array
    {
        $invoice->loadMissing([
            'companyAccount',
            'claim.companyAccount',
            'claim.projectPayments.receipts',
            'claim.invoices.receipts',
            'claimBySchedule.companyAccount',
            'claimBySchedule.projectPayments.receipts',
            'claimBySchedule.invoices.receipts',
        ]);

        $total = round((float) $invoice->total, 2);
        $claim = $invoice->claim ?: $invoice->claimBySchedule;
        $source = 'invoice';

        if ($claim) {
            $claimSummary = $this->summarize($claim);

            $paidAmount = round(min((float) $claimSummary['collected_amount'], $total), 2);
            $dueAmount = round(min(max((float) $claimSummary['remaining_amount'], 0), $total), 2);
            $source = 'claim';
        } else {
            $paidAmount = round(min((float) $invoice->paid_amount, $total), 2);
            $dueAmount = round(min(max((float) $invoice->due_amount, 0), $total), 2);
        }

        $status = DocumentTotals::invoiceStatus(
            $total,
            $paidAmount,
            $invoice->due_date?->toDateString(),
            $invoice->status,
        );

        return [
            'paid_amount' => $paidAmount,
            'due_amount' => $dueAmount,
            'status' => $status,
            'settlement_source' => $source,
            'company_account_id' => $invoice->company_account_id ?: $claim?->company_account_id,
        ];
    }

    public function syncInvoice(Invoice $invoice): void
    {
        app(ClaimInvoiceSyncService::class)->syncInvoicePaymentStatus($invoice);
    }

    public function syncFromReceipt(?PaymentReceipt $receipt, ?int $previousClaimId = null, ?int $previousInvoiceId = null): void
    {
        if ($previousClaimId) {
            $previousClaim = Claim::query()->find($previousClaimId);

            if ($previousClaim) {
                $this->sync($previousClaim);
            }
        }

        if ($previousInvoiceId) {
            $previousInvoice = Invoice::query()->find($previousInvoiceId);

            if ($previousInvoice) {
                $this->syncInvoice($previousInvoice);
            }
        }

        if ($receipt?->invoice) {
            $this->syncInvoice($receipt->invoice);

            return;
        }

        if ($receipt?->claim) {
            app(ClaimInvoiceSyncService::class)->syncClaimStatusFromInvoices($receipt->claim);
        }
    }

    private function resolveStatus(Claim $claim, float $collected, float $remaining, bool $hasActiveInvoices = false): string
    {
        if ($claim->status === 'cancelled') {
            return 'cancelled';
        }

        if ($claim->status === 'draft' && $collected <= 0) {
            return 'draft';
        }

        if ($claim->total > 0 && $remaining <= 0) {
            return 'paid';
        }

        if ($collected > 0) {
            return 'partially_paid';
        }

        if ($hasActiveInvoices) {
            return 'invoiced';
        }

        if ($claim->due_date?->isPast() && ! $claim->due_date?->isToday()) {
            return 'overdue';
        }

        return 'due';
    }
}
