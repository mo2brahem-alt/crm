<?php

namespace App\Console\Commands;

use App\Models\Claim;
use App\Models\Invoice;
use App\Services\ClaimInvoiceSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class LinkExistingInvoicesToClaims extends Command
{
    protected $signature = 'claims:link-existing-invoices {--dry-run : Preview links without writing changes} {--apply : Apply unambiguous links}';

    protected $description = 'Safely link old invoices to claims when the match is unambiguous.';

    public function handle(ClaimInvoiceSyncService $syncService): int
    {
        if (! Schema::hasColumn('invoices', 'claim_id')) {
            $this->error('The invoices.claim_id column does not exist. Run php artisan migrate first.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $matched = 0;
        $ambiguous = 0;
        $unmatched = 0;

        Invoice::query()
            ->whereNull('claim_id')
            ->orderBy('id')
            ->chunkById(100, function ($invoices) use ($apply, $syncService, &$matched, &$ambiguous, &$unmatched): void {
                foreach ($invoices as $invoice) {
                    $claims = $this->matchingClaims($invoice);

                    if ($claims->count() === 1) {
                        $claim = $claims->first();
                        $matched++;

                        $this->line(sprintf(
                            '[%s] invoice #%s -> claim #%s',
                            $apply ? 'APPLY' : 'DRY',
                            $invoice->invoice_number,
                            $claim->claim_number,
                        ));

                        if ($apply) {
                            $invoice->forceFill([
                                'claim_id' => $claim->id,
                                'company_account_id' => $invoice->company_account_id ?: $claim->company_account_id,
                            ])->saveQuietly();

                            $syncService->syncInvoicePaymentStatus($invoice->fresh(['claim', 'receipts']));
                        }

                        continue;
                    }

                    if ($claims->count() > 1) {
                        $ambiguous++;
                        $this->warn("Skipped ambiguous invoice {$invoice->invoice_number} ({$claims->count()} possible claims).");

                        continue;
                    }

                    $unmatched++;
                }
            });

        $this->info("Matched: {$matched}; ambiguous: {$ambiguous}; unmatched: {$unmatched}.");

        if (! $apply) {
            $this->comment('No data was changed. Re-run with --apply to save only unambiguous links.');
        }

        return self::SUCCESS;
    }

    private function matchingClaims(Invoice $invoice)
    {
        return Claim::query()
            ->where('client_id', $invoice->client_id)
            ->when($invoice->project_id, fn ($query) => $query->where('project_id', $invoice->project_id))
            ->when($invoice->contract_payment_schedule_id, fn ($query) => $query->where('contract_payment_schedule_id', $invoice->contract_payment_schedule_id))
            ->when($invoice->change_request_id, fn ($query) => $query->where('change_request_id', $invoice->change_request_id))
            ->whereBetween('total', [
                round((float) $invoice->total, 2) - 0.01,
                round((float) $invoice->total, 2) + 0.01,
            ])
            ->when($invoice->due_date, fn ($query) => $query->whereDate('due_date', $invoice->due_date))
            ->whereNotIn('status', ['cancelled'])
            ->limit(2)
            ->get();
    }
}
