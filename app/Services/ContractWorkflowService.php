<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Contract;
use App\Models\ContractPaymentSchedule;
use App\Models\Invoice;
use App\Models\Project;
use App\Support\DocumentTotals;
use App\Support\ProjectMetrics;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ContractWorkflowService
{
    public function sync(Contract $contract, ?int $actorId = null): Contract
    {
        $contract->loadMissing([
            'client',
            'quotation.project',
            'paymentSchedules',
            'project',
        ]);

        if ($contract->isApprovedLike()) {
            $this->syncBillingDocuments($contract, $actorId);
        }

        if (in_array($contract->status, ['active', 'completed'], true)) {
            $project = $this->ensureProject($contract);
            $this->syncProjectRelations($contract, $project);
        }

        return $contract->fresh([
            'quotation',
            'paymentSchedules',
            'claims.items',
            'invoices.items',
            'project',
        ]);
    }

    private function syncBillingDocuments(Contract $contract, ?int $actorId = null): void
    {
        foreach ($contract->paymentSchedules as $schedule) {
            if ($schedule->status === 'cancelled') {
                continue;
            }

            $amount = $this->scheduleAmount($contract, $schedule);
            $currency = $contract->currency ?: ($contract->quotation?->currency ?: 'EGP');

            $claim = Claim::query()->firstOrNew([
                'contract_id' => $contract->id,
                'contract_payment_schedule_id' => $schedule->id,
            ]);

            $claim->fill([
                'client_id' => $contract->client_id,
                'quotation_id' => $contract->quotation_id,
                'contract_id' => $contract->id,
                'contract_payment_schedule_id' => $schedule->id,
                'project_id' => $contract->project?->id,
                'claim_number' => $claim->claim_number ?: $this->nextClaimNumber(),
                'title' => $schedule->title,
                'issue_date' => $claim->issue_date ?: ($contract->approved_at?->toDateString() ?? now()->toDateString()),
                'due_date' => $schedule->due_date?->toDateString(),
                'subtotal' => $amount,
                'discount' => 0,
                'tax' => 0,
                'total' => $amount,
                'currency' => $currency,
                'notes' => $claim->exists ? $claim->notes : ($schedule->notes ?: $contract->notes),
                'created_by' => $claim->exists ? $claim->created_by : $actorId,
                'updated_by' => $actorId,
            ]);

            if (! $claim->exists || in_array($claim->status, ['draft', 'due', 'overdue'], true)) {
                $claim->status = DocumentTotals::claimStatus(
                    $schedule->due_date?->toDateString(),
                    $claim->status,
                );
            }

            $claim->save();
            $this->syncSingleItem(
                $claim->items(),
                $schedule->title,
                $schedule->description,
                $amount,
            );

            $invoice = Invoice::query()->firstOrNew([
                'contract_id' => $contract->id,
                'contract_payment_schedule_id' => $schedule->id,
            ]);

            $paidAmount = min((float) ($invoice->paid_amount ?? 0), $amount);

            $invoice->fill([
                'client_id' => $contract->client_id,
                'claim_id' => $claim->id,
                'quotation_id' => $contract->quotation_id,
                'contract_id' => $contract->id,
                'contract_payment_schedule_id' => $schedule->id,
                'company_account_id' => $invoice->company_account_id ?: $claim->company_account_id,
                'project_id' => $contract->project?->id,
                'invoice_number' => $invoice->invoice_number ?: $this->nextInvoiceNumber(),
                'title' => $schedule->title,
                'issue_date' => $invoice->issue_date ?: ($contract->approved_at?->toDateString() ?? now()->toDateString()),
                'due_date' => $schedule->due_date?->toDateString(),
                'subtotal' => $amount,
                'discount' => 0,
                'tax' => 0,
                'total' => $amount,
                'paid_amount' => $paidAmount,
                'due_amount' => DocumentTotals::dueAmount($amount, $paidAmount),
                'currency' => $currency,
                'notes' => $invoice->exists ? $invoice->notes : ($schedule->notes ?: $contract->notes),
                'created_by' => $invoice->exists ? $invoice->created_by : $actorId,
                'updated_by' => $actorId,
            ]);

            $requestedInvoiceStatus = $invoice->status === 'cancelled'
                ? 'cancelled'
                : ($invoice->status === 'draft' ? 'draft' : 'issued');

            $invoice->status = DocumentTotals::invoiceStatus(
                $amount,
                $paidAmount,
                $schedule->due_date?->toDateString(),
                $requestedInvoiceStatus,
            );

            $invoice->save();
            $this->syncSingleItem(
                $invoice->items(),
                $schedule->title,
                $schedule->description,
                $amount,
            );

            $schedule->forceFill([
                'amount' => $amount,
                'status' => $this->scheduleStatus($schedule, $claim->status, $invoice->status),
            ])->save();
        }
    }

    public function ensureProject(Contract $contract): Project
    {
        if ($contract->project) {
            return $contract->project;
        }

        $quotation = $contract->quotation;
        $legacyProject = $quotation?->project;

        if ($legacyProject && ! $legacyProject->contract_id) {
            $legacyProject->update([
                'contract_id' => $contract->id,
                'quotation_id' => $legacyProject->quotation_id ?: $contract->quotation_id,
            ]);

            return $legacyProject->fresh();
        }

        $financials = ProjectMetrics::financials((float) $contract->total_amount, 0);

        return Project::query()->create([
            'client_id' => $contract->client_id,
            'quotation_id' => $contract->quotation_id,
            'contract_id' => $contract->id,
            'name' => $contract->title,
            'slug' => $this->projectSlug($contract),
            'type' => $quotation?->project?->type ?? 'other',
            'currency' => $contract->currency ?: ($quotation?->currency ?: ($quotation?->project?->currency ?? 'EGP')),
            'description' => $contract->description ?: $quotation?->description,
            'price' => $contract->total_amount,
            'cost' => 0,
            'profit' => $financials['profit'],
            'profit_percentage' => $financials['profit_percentage'],
            'start_date' => $contract->start_date,
            'expected_delivery_date' => $contract->expected_end_date,
            'status' => 'new',
            'notes' => $contract->notes,
        ]);
    }

    public function syncProjectRelations(Contract $contract, Project $project): void
    {
        $contract->claims()->whereNull('project_id')->update(['project_id' => $project->id]);
        $contract->invoices()->whereNull('project_id')->update(['project_id' => $project->id]);

        if ($contract->quotation && ! $contract->quotation->project_id) {
            $contract->quotation->update(['project_id' => $project->id]);
        }
    }

    private function syncSingleItem(HasMany $relation, string $title, ?string $description, float $amount): void
    {
        $relation->delete();
        $relation->create([
            'item_name' => $title,
            'description' => $description,
            'quantity' => 1,
            'unit_price' => $amount,
            'total' => $amount,
        ]);
    }

    private function scheduleAmount(Contract $contract, ContractPaymentSchedule $schedule): float
    {
        if ((float) $schedule->amount > 0) {
            return round((float) $schedule->amount, 2);
        }

        if ((float) $schedule->percentage > 0) {
            return round(((float) $contract->total_amount * (float) $schedule->percentage) / 100, 2);
        }

        return 0;
    }

    private function scheduleStatus(ContractPaymentSchedule $schedule, string $claimStatus, string $invoiceStatus): string
    {
        if ($schedule->status === 'cancelled') {
            return 'cancelled';
        }

        if (in_array($claimStatus, ['paid'], true) && $invoiceStatus === 'paid') {
            return 'completed';
        }

        if ($invoiceStatus !== 'draft') {
            return 'invoiced';
        }

        if ($claimStatus !== 'draft') {
            return 'claimed';
        }

        return 'ready';
    }

    private function projectSlug(Contract $contract): string
    {
        $base = Str::slug($contract->title.' '.$contract->contract_number);

        return $base !== '' ? $base : ('contract-'.$contract->id);
    }

    private function nextClaimNumber(): string
    {
        $prefix = 'CLM-'.now()->format('Ymd');
        $sequence = Claim::query()
            ->where('claim_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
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
