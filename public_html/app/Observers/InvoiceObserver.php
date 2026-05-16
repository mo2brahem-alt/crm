<?php

namespace App\Observers;

use App\Models\Claim;
use App\Models\Invoice;
use App\Services\ClaimInvoiceSyncService;

class InvoiceObserver
{
    public function saving(Invoice $invoice): void
    {
        if (! $invoice->claim_id || $invoice->company_account_id) {
            return;
        }

        $accountId = Claim::query()
            ->whereKey($invoice->claim_id)
            ->value('company_account_id');

        if ($accountId) {
            $invoice->company_account_id = $accountId;
        }
    }

    public function saved(Invoice $invoice): void
    {
        app(ClaimInvoiceSyncService::class)->syncInvoicePaymentStatus(
            $invoice->fresh(['claim.companyAccount', 'claimBySchedule.companyAccount', 'receipts'])
        );
    }

    public function deleted(Invoice $invoice): void
    {
        $claimId = $invoice->claim_id ?: $invoice->claimBySchedule?->id;

        if (! $claimId) {
            return;
        }

        $claim = Claim::query()->find($claimId);

        if ($claim) {
            app(ClaimInvoiceSyncService::class)->syncClaimStatusFromInvoices($claim);
        }
    }
}
