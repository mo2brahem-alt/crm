<?php

namespace App\Observers;

use App\Models\Claim;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Services\ClaimInvoiceSyncService;
use App\Services\CompanyAccountLedgerService;

class PaymentReceiptObserver
{
    public function created(PaymentReceipt $paymentReceipt): void
    {
        $this->syncReceipt($paymentReceipt);
    }

    public function updated(PaymentReceipt $paymentReceipt): void
    {
        $previousClaimId = (int) $paymentReceipt->getOriginal('claim_id') ?: null;
        $previousInvoiceId = (int) $paymentReceipt->getOriginal('invoice_id') ?: null;

        $this->syncReceipt($paymentReceipt);
        $this->syncPreviousReferences($paymentReceipt, $previousClaimId, $previousInvoiceId);
    }

    public function deleted(PaymentReceipt $paymentReceipt): void
    {
        app(CompanyAccountLedgerService::class)->deleteReceiptCollection($paymentReceipt);
        $this->syncReferences($paymentReceipt->claim_id, $paymentReceipt->invoice_id);
    }

    private function syncReceipt(PaymentReceipt $paymentReceipt): void
    {
        $paymentReceipt->loadMissing(['companyAccount', 'claim', 'invoice', 'project', 'client']);

        $ledger = app(CompanyAccountLedgerService::class);

        if ($paymentReceipt->company_account_id) {
            $ledger->syncReceiptCollection($paymentReceipt, auth()->id());
        } else {
            $ledger->deleteReceiptCollection($paymentReceipt);
        }

        $this->syncReferences($paymentReceipt->claim_id, $paymentReceipt->invoice_id);
    }

    private function syncPreviousReferences(PaymentReceipt $paymentReceipt, ?int $previousClaimId, ?int $previousInvoiceId): void
    {
        if ($previousClaimId && (int) $paymentReceipt->claim_id !== $previousClaimId) {
            $this->syncReferences($previousClaimId, null);
        }

        if ($previousInvoiceId && (int) $paymentReceipt->invoice_id !== $previousInvoiceId) {
            $this->syncReferences(null, $previousInvoiceId);
        }
    }

    private function syncReferences(?int $claimId, ?int $invoiceId): void
    {
        $sync = app(ClaimInvoiceSyncService::class);

        if ($invoiceId) {
            $invoice = Invoice::query()->find($invoiceId);

            if ($invoice) {
                $sync->syncInvoicePaymentStatus($invoice);

                return;
            }
        }

        if ($claimId) {
            $claim = Claim::query()->find($claimId);

            if ($claim) {
                $sync->syncClaimStatusFromInvoices($claim);
            }
        }
    }
}
