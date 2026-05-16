<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Invoice;
use App\Support\DocumentTotals;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClaimInvoiceSyncService
{
    private const IGNORED_INVOICE_STATUSES = ['cancelled', 'void'];

    public function createInvoiceFromClaim(Claim $claim): Invoice
    {
        $this->validateClaimCanBeInvoiced($claim);

        return DB::transaction(function () use ($claim): Invoice {
            $claim->loadMissing(['items', 'companyAccount']);

            $invoice = Invoice::query()->create([
                'client_id' => $claim->client_id,
                'claim_id' => $claim->id,
                'quotation_id' => $claim->quotation_id,
                'contract_id' => $claim->contract_id,
                'contract_payment_schedule_id' => $claim->contract_payment_schedule_id,
                'company_account_id' => $claim->company_account_id,
                'project_id' => $claim->project_id,
                'change_request_id' => $claim->change_request_id,
                'invoice_number' => $this->nextInvoiceNumber(),
                'title' => $claim->title,
                'issue_date' => now()->toDateString(),
                'due_date' => $claim->due_date?->toDateString(),
                'subtotal' => $claim->subtotal,
                'discount' => $claim->discount,
                'tax' => $claim->tax,
                'total' => $claim->total,
                'paid_amount' => 0,
                'due_amount' => $claim->total,
                'currency' => $claim->currency ?: 'EGP',
                'status' => 'issued',
                'notes' => $claim->notes,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $invoice->items()->createMany(
                $claim->items->map(fn ($item): array => [
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total' => $item->total,
                ])->values()->all()
            );

            $this->syncInvoicePaymentStatus($invoice->fresh(['claim', 'receipts']));

            return $invoice->fresh(['claim', 'companyAccount', 'items']);
        });
    }

    public function syncInvoicePaymentStatus(Invoice $invoice): void
    {
        $invoice->loadMissing(['claim.companyAccount', 'claimBySchedule.companyAccount', 'receipts']);

        $claim = $invoice->claim ?: $invoice->claimBySchedule;

        if ($claim) {
            $this->syncClaimCompanyAccountToInvoice($claim, $invoice);
        }

        if (! in_array($invoice->status, self::IGNORED_INVOICE_STATUSES, true)) {
            $total = round((float) $invoice->total, 2);
            $paidAmount = $this->invoicePaidAmount($invoice);
            $paidAmount = round(min(max($paidAmount, 0), $total), 2);
            $dueAmount = DocumentTotals::dueAmount($total, $paidAmount);
            $requestedStatus = $paidAmount > 0 ? null : $invoice->status;
            $status = DocumentTotals::invoiceStatus(
                $total,
                $paidAmount,
                $invoice->due_date?->toDateString(),
                $requestedStatus,
            );

            $updates = [
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'status' => $status,
            ];

            if ($claim && ! $invoice->claim_id) {
                $updates['claim_id'] = $claim->id;
            }

            if ($this->invoiceNeedsUpdate($invoice, $updates)) {
                $invoice->forceFill($updates)->saveQuietly();
            }
        }

        if ($claim) {
            $this->syncClaimStatusFromInvoices($claim->fresh());
        }
    }

    public function syncClaimStatusFromInvoices(Claim $claim): void
    {
        $claim->loadMissing(['projectPayments.receipts']);

        if ($claim->status === 'cancelled') {
            return;
        }

        $total = round((float) $claim->total, 2);
        $activeInvoices = $this->activeInvoicesForClaim($claim);

        if ($activeInvoices->isNotEmpty()) {
            $paidAmount = round(min($activeInvoices->sum(fn (Invoice $invoice) => $this->invoicePaidAmount($invoice)), $total), 2);
            $status = $this->claimStatusFromPaidAmount($claim, $total, $paidAmount, true);
        } else {
            $paidAmount = round(min((float) $claim->projectPayments->sum('paid_amount'), $total), 2);
            $status = $this->claimStatusFromPaidAmount($claim, $total, $paidAmount, false);
        }

        $remainingAmount = DocumentTotals::dueAmount($total, $paidAmount);
        $updates = [
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'status' => $status,
        ];

        if (
            round((float) $claim->paid_amount, 2) !== $updates['paid_amount']
            || round((float) $claim->remaining_amount, 2) !== $updates['remaining_amount']
            || $claim->status !== $updates['status']
        ) {
            $claim->forceFill($updates)->saveQuietly();
        }
    }

    public function syncClaimCompanyAccountToInvoice(Claim $claim, Invoice $invoice): void
    {
        if (! $claim->company_account_id || $invoice->company_account_id) {
            return;
        }

        $invoice->forceFill([
            'company_account_id' => $claim->company_account_id,
        ])->saveQuietly();
    }

    public function validateClaimCanBeInvoiced(Claim $claim): void
    {
        if ($claim->status === 'cancelled') {
            throw ValidationException::withMessages([
                'claim_id' => 'لا يمكن إصدار فاتورة من مطالبة ملغاة.',
            ]);
        }

        if ($claim->status === 'draft') {
            throw ValidationException::withMessages([
                'claim_id' => 'لا يمكن إصدار فاتورة من مطالبة مسودة قبل اعتمادها.',
            ]);
        }

        if (! $claim->company_account_id) {
            throw ValidationException::withMessages([
                'company_account_id' => 'يجب تحديد حساب شركة للتحصيل على المطالبة قبل إصدار الفاتورة.',
            ]);
        }
    }

    public function invoicePaidAmount(Invoice $invoice): float
    {
        $receiptTotal = $invoice->relationLoaded('receipts')
            ? $invoice->receipts->sum('amount_received')
            : $invoice->receipts()->sum('amount_received');

        if (round((float) $receiptTotal, 2) > 0) {
            return round((float) $receiptTotal, 2);
        }

        return round((float) $invoice->paid_amount, 2);
    }

    private function activeInvoicesForClaim(Claim $claim): Collection
    {
        $directInvoices = $claim->invoices()
            ->with('receipts')
            ->whereNotIn('status', self::IGNORED_INVOICE_STATUSES)
            ->get();

        if ($directInvoices->isNotEmpty() || ! $claim->contract_payment_schedule_id) {
            return $directInvoices;
        }

        return Invoice::query()
            ->with('receipts')
            ->where('contract_payment_schedule_id', $claim->contract_payment_schedule_id)
            ->whereNotIn('status', self::IGNORED_INVOICE_STATUSES)
            ->get();
    }

    private function claimStatusFromPaidAmount(Claim $claim, float $total, float $paidAmount, bool $hasActiveInvoices): string
    {
        if ($claim->status === 'draft' && ! $hasActiveInvoices && $paidAmount <= 0) {
            return 'draft';
        }

        if ($total > 0 && $paidAmount >= $total) {
            return 'paid';
        }

        if ($paidAmount > 0) {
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

    private function invoiceNeedsUpdate(Invoice $invoice, array $updates): bool
    {
        foreach ($updates as $key => $value) {
            if (is_float($value)) {
                if (round((float) $invoice->{$key}, 2) !== $value) {
                    return true;
                }

                continue;
            }

            if ((string) $invoice->{$key} !== (string) $value) {
                return true;
            }
        }

        return false;
    }

    private function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ymd');
        $sequence = Invoice::query()
            ->where('invoice_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }
}
