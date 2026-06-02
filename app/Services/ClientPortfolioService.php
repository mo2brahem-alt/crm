<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Models\ProjectStudyFile;
use App\Models\Quotation;
use App\Support\ErpOptions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ClientPortfolioService
{
    public function __construct(
        private readonly ClaimSettlementService $claimSettlementService,
        private readonly ProjectStudyFileService $studyFileService,
    ) {
    }

    public function claimOptionsForProject(Project $project, ?int $selectedClaimId = null): array
    {
        return $this->claimsQueryForProject($project)
            ->with([
                'contractPaymentSchedule:id,title,due_date,payment_type',
                'invoiceBySchedule:id,contract_payment_schedule_id,invoice_number,paid_amount,due_amount,status',
                'projectPayments.receipts:id,project_payment_id',
            ])
            ->orderBy('issue_date')
            ->get()
            ->map(function (Claim $claim) {
                $summary = $this->claimSettlementService->summarize($claim);

                return [
                    'id' => $claim->id,
                    'claim_number' => $claim->claim_number,
                    'title' => $claim->title,
                    'issue_date' => $claim->issue_date?->toDateString(),
                    'due_date' => $claim->due_date?->toDateString(),
                    'status' => $summary['status'],
                    'status_label' => $summary['status_label'],
                    'total' => (float) $claim->total,
                    'collected_amount' => $summary['collected_amount'],
                    'remaining_amount' => $summary['remaining_amount'],
                    'settlement_source' => $summary['settlement_source'],
                    'linked_payments_count' => $summary['linked_payments_count'],
                    'linked_receipts_count' => $summary['linked_receipts_count'],
                    'schedule_title' => $claim->contractPaymentSchedule?->title,
                    'payment_type' => $claim->contractPaymentSchedule?->payment_type,
                    'payment_type_label' => $claim->contractPaymentSchedule
                        ? (ErpOptions::labels('contract_payment_types')[$claim->contractPaymentSchedule->payment_type] ?? $claim->contractPaymentSchedule->payment_type)
                        : null,
                    'invoice_number' => $claim->invoiceBySchedule?->invoice_number,
                    'suggested_amount' => $summary['remaining_amount'] > 0
                        ? $summary['remaining_amount']
                        : (float) $claim->total,
                ];
            })
            ->filter(fn (array $claim) => $claim['remaining_amount'] > 0 || $claim['id'] === $selectedClaimId)
            ->values()
            ->all();
    }

    public function claimsForProject(Project $project): Collection
    {
        return $this->claimsQueryForProject($project)->get();
    }

    public function invoicesForProject(Project $project): Collection
    {
        return $this->invoicesQueryForProject($project)->get();
    }

    public function contractsForProject(Project $project): Collection
    {
        return $this->contractsQueryForProject($project)->get();
    }

    public function quotationsForProject(Project $project): Collection
    {
        return $this->quotationsQueryForProject($project)->get();
    }

    public function projectFinancialSnapshot(Project $project): array
    {
        $project->loadMissing(['payments.receipts', 'payments.claim', 'stages', 'attachments', 'changeRequests']);

        $quotations = $this->quotationsQueryForProject($project)
            ->latest('issue_date')
            ->get();
        $contracts = $this->contractsQueryForProject($project)
            ->with(['quotation:id,quotation_number,title,project_id', 'paymentSchedules:id,contract_id,title,amount,status,due_date'])
            ->latest('contract_date')
            ->get();
        $claims = $this->claimsQueryForProject($project)
            ->with([
                'contractPaymentSchedule:id,title,due_date,payment_type',
                'invoiceBySchedule:id,contract_payment_schedule_id,invoice_number,paid_amount,due_amount,status',
                'projectPayments.receipts:id,project_payment_id',
                'changeRequest:id,cr_number,title,status',
            ])
            ->latest('issue_date')
            ->get();
        $invoices = $this->invoicesQueryForProject($project)
            ->with([
                'contractPaymentSchedule:id,title,due_date,payment_type',
                'changeRequest:id,cr_number,title,status',
            ])
            ->latest('issue_date')
            ->get();

        $claimsData = $claims->map(function (Claim $claim) {
            $summary = $this->claimSettlementService->summarize($claim);

            return [
                'id' => $claim->id,
                'claim_number' => $claim->claim_number,
                'title' => $claim->title,
                'issue_date' => $claim->issue_date?->toDateString(),
                'due_date' => $claim->due_date?->toDateString(),
                'total' => (float) $claim->total,
                'status' => $summary['status'],
                'status_label' => $summary['status_label'],
                'collected_amount' => $summary['collected_amount'],
                'remaining_amount' => $summary['remaining_amount'],
                'linked_payments_count' => $summary['linked_payments_count'],
                'linked_receipts_count' => $summary['linked_receipts_count'],
                'schedule_title' => $claim->contractPaymentSchedule?->title,
                'invoice_number' => $claim->invoiceBySchedule?->invoice_number,
                'change_request_number' => $claim->changeRequest?->cr_number,
                'show_url' => route('claims.show', $claim),
                'print_url' => route('claims.print', $claim),
            ];
        })->values();

        $invoicesData = $invoices->map(fn (Invoice $invoice) => [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'title' => $invoice->title,
            'issue_date' => $invoice->issue_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'total' => (float) $invoice->total,
            'paid_amount' => (float) $invoice->paid_amount,
            'due_amount' => (float) $invoice->due_amount,
            'status' => $invoice->status,
            'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
            'schedule_title' => $invoice->contractPaymentSchedule?->title,
            'change_request_number' => $invoice->changeRequest?->cr_number,
            'show_url' => route('invoices.show', $invoice),
            'print_url' => route('invoices.print', $invoice),
        ])->values();

        $contractsData = $contracts->map(fn (Contract $contract) => [
            'id' => $contract->id,
            'contract_number' => $contract->contract_number,
            'title' => $contract->title,
            'status' => $contract->status,
            'status_label' => ErpOptions::labels('contract_statuses')[$contract->status] ?? $contract->status,
            'contract_date' => $contract->contract_date?->toDateString(),
            'total_amount' => (float) $contract->total_amount,
            'payment_schedules_count' => $contract->paymentSchedules->count(),
            'show_url' => route('contracts.show', $contract),
            'print_url' => route('contracts.print', $contract),
        ])->values();

        $quotationsData = $quotations->map(fn (Quotation $quotation) => [
            'id' => $quotation->id,
            'quotation_number' => $quotation->quotation_number,
            'title' => $quotation->title,
            'status' => $quotation->status,
            'status_label' => ErpOptions::labels('quotation_statuses')[$quotation->status] ?? $quotation->status,
            'issue_date' => $quotation->issue_date?->toDateString(),
            'total' => (float) $quotation->total,
            'show_url' => route('quotations.show', $quotation),
            'print_url' => route('quotations.print', $quotation),
        ])->values();

        $paymentSummary = $project->paymentSummary();
        $approvedContractualValue = round((float) $contracts
            ->whereIn('status', ['approved', 'active', 'completed'])
            ->sum('total_amount'), 2);
        $acceptedQuotationsTotal = round((float) $quotations
            ->where('status', 'accepted')
            ->sum('total'), 2);
        $claimsTotal = round((float) $claimsData->sum('total'), 2);
        $claimsCollected = round((float) $claimsData->sum('collected_amount'), 2);
        $claimsRemaining = round((float) $claimsData->sum('remaining_amount'), 2);
        $invoicesTotal = round((float) $invoicesData->sum('total'), 2);
        $invoicesCollected = round((float) $invoicesData->sum('paid_amount'), 2);
        $invoicesOutstanding = round((float) $invoicesData->sum('due_amount'), 2);

        $contractualValue = $approvedContractualValue > 0
            ? $approvedContractualValue
            : ($acceptedQuotationsTotal > 0 ? $acceptedQuotationsTotal : round((float) $project->price, 2));
        $collectedTotal = round(max($invoicesCollected, (float) $paymentSummary['received'], $claimsCollected), 2);
        $outstandingTotal = round(max($invoicesOutstanding, (float) $paymentSummary['remaining'], $claimsRemaining), 2);

        return [
            'summary' => [
                'contractual_value' => $contractualValue,
                'accepted_quotations_total' => $acceptedQuotationsTotal,
                'claims_total' => $claimsTotal,
                'invoices_total' => $invoicesTotal,
                'collected_total' => $collectedTotal,
                'outstanding_total' => $outstandingTotal,
                'payments_agreed_total' => round((float) $paymentSummary['agreed'], 2),
                'payments_received_total' => round((float) $paymentSummary['received'], 2),
                'payments_remaining_total' => round((float) $paymentSummary['remaining'], 2),
                'stages_count' => $project->stages->count(),
                'attachments_count' => $project->attachments->count(),
                'change_requests_count' => $project->changeRequests->count(),
            ],
            'quotations' => $quotationsData->all(),
            'contracts' => $contractsData->all(),
            'claims' => $claimsData->all(),
            'invoices' => $invoicesData->all(),
        ];
    }

    public function buildClientProfile(Client $client): array
    {
        $client->loadMissing('user');

        $projects = $client->projects()
            ->with([
                'stages',
                'attachments',
                'studyFiles.uploader',
                'changeRequests',
                'payments.receipts',
                'payments.claim.invoiceBySchedule',
                'quotation',
                'contract',
            ])
            ->orderByDesc('start_date')
            ->get();

        $projectsById = $projects->keyBy('id');
        $projectRows = $projects->map(function (Project $project) {
            $snapshot = $this->projectFinancialSnapshot($project);
            $latestReceipt = $project->payments
                ->flatMap->receipts
                ->sortByDesc(fn ($receipt) => $receipt->receipt_date?->toDateString())
                ->first();
            $latestActivity = collect([
                $project->updated_at?->toDateString(),
                $latestReceipt?->receipt_date?->toDateString(),
                collect($snapshot['claims'])->max('issue_date'),
                collect($snapshot['invoices'])->max('issue_date'),
            ])->filter()->max();

            return [
                'id' => $project->id,
                'name' => $project->name,
                'currency' => $project->currency ?: 'EGP',
                'currency_label' => ErpOptions::labels('project_currencies')[$project->currency ?: 'EGP'] ?? ($project->currency ?: 'EGP'),
                'status' => $project->status,
                'status_label' => ErpOptions::labels('project_statuses')[$project->status] ?? $project->status,
                'progress_percentage' => $project->stageProgress(),
                'contractual_value' => (float) $snapshot['summary']['contractual_value'],
                'claims_total' => (float) $snapshot['summary']['claims_total'],
                'invoices_total' => (float) $snapshot['summary']['invoices_total'],
                'collected_total' => (float) $snapshot['summary']['collected_total'],
                'outstanding_total' => (float) $snapshot['summary']['outstanding_total'],
                'stages_count' => (int) $snapshot['summary']['stages_count'],
                'attachments_count' => (int) $snapshot['summary']['attachments_count'],
                'payments_count' => $project->payments->count(),
                'claims_count' => count($snapshot['claims']),
                'invoices_count' => count($snapshot['invoices']),
                'change_requests_count' => (int) $snapshot['summary']['change_requests_count'],
                'study_files_count' => $project->studyFiles->count(),
                'start_date' => $project->start_date?->toDateString(),
                'expected_delivery_date' => $project->expected_delivery_date?->toDateString(),
                'actual_delivery_date' => $project->actual_delivery_date?->toDateString(),
                'latest_activity_date' => $latestActivity,
                'show_url' => route('projects.show', $project),
            ];
        })->values();

        $claims = $client->claims()
            ->with([
                'quotation:id,project_id',
                'contract.quotation:id,project_id',
                'changeRequest:id,project_id,cr_number',
                'contractPaymentSchedule:id,title',
                'invoiceBySchedule:id,contract_payment_schedule_id,invoice_number,paid_amount,due_amount,status',
                'projectPayments.receipts:id,project_payment_id',
            ])
            ->latest('issue_date')
            ->get()
            ->map(function (Claim $claim) use ($projectsById) {
                $summary = $this->claimSettlementService->summarize($claim);
                $projectId = $this->resolveDocumentProjectId($claim);
                $project = $projectId ? $projectsById->get($projectId) : null;

                return [
                    'id' => $claim->id,
                    'project_id' => $projectId,
                    'project_name' => $project?->name,
                    'currency' => $claim->currency ?: ($project?->currency ?: 'EGP'),
                    'claim_number' => $claim->claim_number,
                    'title' => $claim->title,
                    'issue_date' => $claim->issue_date?->toDateString(),
                    'due_date' => $claim->due_date?->toDateString(),
                    'total' => (float) $claim->total,
                    'collected_amount' => $summary['collected_amount'],
                    'remaining_amount' => $summary['remaining_amount'],
                    'status' => $summary['status'],
                    'status_label' => $summary['status_label'],
                    'invoice_number' => $claim->invoiceBySchedule?->invoice_number,
                    'show_url' => route('claims.show', $claim),
                ];
            })
            ->values();

        $invoices = $client->invoices()
            ->with([
                'quotation:id,project_id',
                'contract.quotation:id,project_id',
                'changeRequest:id,project_id,cr_number',
                'contractPaymentSchedule:id,title',
            ])
            ->latest('issue_date')
            ->get()
            ->map(function (Invoice $invoice) use ($projectsById) {
                $projectId = $this->resolveDocumentProjectId($invoice);
                $project = $projectId ? $projectsById->get($projectId) : null;

                return [
                    'id' => $invoice->id,
                    'project_id' => $projectId,
                    'project_name' => $project?->name,
                    'currency' => $invoice->currency ?: ($project?->currency ?: 'EGP'),
                    'invoice_number' => $invoice->invoice_number,
                    'title' => $invoice->title,
                    'issue_date' => $invoice->issue_date?->toDateString(),
                    'due_date' => $invoice->due_date?->toDateString(),
                    'total' => (float) $invoice->total,
                    'paid_amount' => (float) $invoice->paid_amount,
                    'due_amount' => (float) $invoice->due_amount,
                    'status' => $invoice->status,
                    'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
                    'show_url' => route('invoices.show', $invoice),
                ];
            })
            ->values();

        $payments = ProjectPayment::query()
            ->whereHas('project', fn (Builder $query) => $query->where('client_id', $client->id))
            ->with(['project:id,name', 'claim:id,claim_number,title'])
            ->latest('due_date')
            ->get()
            ->map(fn (ProjectPayment $payment) => [
                'id' => $payment->id,
                'project_name' => $payment->project?->name,
                'title' => $payment->title,
                'claim_number' => $payment->claim?->claim_number,
                'amount' => (float) $payment->amount,
                'paid_amount' => (float) $payment->paid_amount,
                'remaining_amount' => (float) $payment->remaining_amount,
                'status' => $payment->status,
                'status_label' => ErpOptions::labels('payment_statuses')[$payment->status] ?? $payment->status,
                'due_date' => $payment->due_date?->toDateString(),
                'paid_date' => $payment->paid_date?->toDateString(),
            ])
            ->values();

        $receipts = PaymentReceipt::query()
            ->where('client_id', $client->id)
            ->with(['project:id,name', 'payment:id,title,claim_id'])
            ->latest('receipt_date')
            ->get()
            ->map(fn (PaymentReceipt $receipt) => [
                'id' => $receipt->id,
                'project_name' => $receipt->project?->name,
                'receipt_number' => $receipt->receipt_number,
                'receipt_date' => $receipt->receipt_date?->toDateString(),
                'amount_received' => (float) $receipt->amount_received,
                'payment_title' => $receipt->payment?->title,
                'show_url' => route('payment-receipts.show', $receipt),
            ])
            ->values();

        $summary = [
            'projects_count' => $projects->count(),
            'active_projects_count' => $projects->whereIn('status', ['new', 'in_progress', 'on_hold'])->count(),
            'completed_projects_count' => $projects->whereIn('status', ['completed', 'delivered', 'closed'])->count(),
            'contractual_total' => round((float) $projectRows->sum('contractual_value'), 2),
            'claims_total' => round((float) $projectRows->sum('claims_total'), 2),
            'invoices_total' => round((float) $projectRows->sum('invoices_total'), 2),
            'collected_total' => round((float) $projectRows->sum('collected_total'), 2),
            'outstanding_total' => round((float) $projectRows->sum('outstanding_total'), 2),
            'contracts_count' => $client->contracts()->count(),
            'quotations_count' => $client->quotations()->count(),
            'claims_count' => $claims->count(),
            'invoices_count' => $invoices->count(),
            'change_requests_count' => $projects->sum(fn (Project $project) => $project->changeRequests->count()),
            'study_files_count' => $projects->sum(fn (Project $project) => $project->studyFiles->count()),
        ];
        $financialTotalsByCurrency = $projectRows
            ->groupBy('currency')
            ->map(function (Collection $rows, string $currency) {
                return [
                    'currency' => $currency,
                    'currency_label' => ErpOptions::labels('project_currencies')[$currency] ?? $currency,
                    'contractual_total' => round((float) $rows->sum('contractual_value'), 2),
                    'claims_total' => round((float) $rows->sum('claims_total'), 2),
                    'invoices_total' => round((float) $rows->sum('invoices_total'), 2),
                    'collected_total' => round((float) $rows->sum('collected_total'), 2),
                    'outstanding_total' => round((float) $rows->sum('outstanding_total'), 2),
                ];
            })
            ->values()
            ->all();

        $today = Carbon::today()->toDateString();
        $studyFiles = $projects
            ->flatMap(fn (Project $project) => $project->studyFiles->map(fn (ProjectStudyFile $studyFile) => [
                'id' => $studyFile->id,
                'project_id' => $project->id,
                'project_name' => $project->name,
                'title' => $studyFile->title,
                'description' => $studyFile->description,
                'original_file_name' => $studyFile->original_file_name,
                'mime_type' => $studyFile->mime_type,
                'file_size' => $studyFile->file_size,
                'visibility_type' => $studyFile->visibility_type,
                'visibility_label' => ErpOptions::labels('project_study_file_visibility_types')[$studyFile->visibility_type] ?? $studyFile->visibility_type,
                'is_client_viewable' => (bool) $studyFile->is_client_viewable,
                'preview_type' => $studyFile->previewType(),
                'uploaded_by' => $studyFile->uploader?->name,
                'created_at' => $studyFile->created_at?->toDateString(),
                'viewer_url' => $this->studyFileService->temporaryViewerUrl($studyFile),
            ]))
            ->sortBy([
                ['project_name', 'asc'],
                ['created_at', 'desc'],
            ])
            ->values()
            ->all();

        return [
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'company_name' => $client->company_name,
                'phone' => $client->phone,
                'email' => $client->email,
                'address' => $client->address,
                'contact_person' => $client->contact_person,
                'notes' => $client->notes,
                'logo_url' => $client->logoUrl(),
            ],
            'portal_account' => [
                'name' => $client->user?->name,
                'email' => $client->user?->email,
                'has_account' => (bool) $client->user,
                'last_login_at' => null,
            ],
            'summary' => $summary,
            'financial_totals_by_currency' => $financialTotalsByCurrency,
            'projects' => $projectRows->all(),
            'study_files' => $studyFiles,
            'financial' => [
                'claims' => $claims->all(),
                'invoices' => $invoices->all(),
                'payments' => $payments->all(),
                'receipts' => $receipts->all(),
                'upcoming_dues' => $invoices
                    ->where('due_amount', '>', 0)
                    ->filter(fn (array $invoice) => $invoice['due_date'] && $invoice['due_date'] >= $today)
                    ->sortBy('due_date')
                    ->take(10)
                    ->values()
                    ->all(),
            ],
            'execution' => [
                'delayed_projects' => $projectRows
                    ->filter(fn (array $project) => $project['expected_delivery_date'] && $project['expected_delivery_date'] < $today && ! in_array($project['status'], ['completed', 'delivered', 'closed', 'cancelled'], true))
                    ->values()
                    ->all(),
                'near_delivery_projects' => $projectRows
                    ->filter(fn (array $project) => $project['expected_delivery_date'] && $project['expected_delivery_date'] >= $today && $project['expected_delivery_date'] <= Carbon::today()->addDays(14)->toDateString())
                    ->values()
                    ->all(),
                'on_hold_projects' => $projectRows->where('status', 'on_hold')->values()->all(),
                'completed_projects' => $projectRows->whereIn('status', ['completed', 'delivered', 'closed'])->values()->all(),
            ],
        ];
    }

    public function claimsQueryForProject(Project $project): Builder
    {
        return Claim::query()
            ->where(function (Builder $query) use ($project) {
                $query
                    ->where('project_id', $project->id)
                    ->orWhereHas('quotation', fn (Builder $quotationQuery) => $quotationQuery->where('project_id', $project->id))
                    ->orWhereHas('contract.quotation', fn (Builder $quotationQuery) => $quotationQuery->where('project_id', $project->id))
                    ->orWhereHas('changeRequest', fn (Builder $changeRequestQuery) => $changeRequestQuery->where('project_id', $project->id));
            });
    }

    public function invoicesQueryForProject(Project $project): Builder
    {
        return Invoice::query()
            ->where(function (Builder $query) use ($project) {
                $query
                    ->where('project_id', $project->id)
                    ->orWhereHas('quotation', fn (Builder $quotationQuery) => $quotationQuery->where('project_id', $project->id))
                    ->orWhereHas('contract.quotation', fn (Builder $quotationQuery) => $quotationQuery->where('project_id', $project->id))
                    ->orWhereHas('changeRequest', fn (Builder $changeRequestQuery) => $changeRequestQuery->where('project_id', $project->id));
            });
    }

    public function contractsQueryForProject(Project $project): Builder
    {
        return Contract::query()
            ->whereHas('quotation', fn (Builder $quotationQuery) => $quotationQuery->where('project_id', $project->id));
    }

    public function quotationsQueryForProject(Project $project): Builder
    {
        return Quotation::query()
            ->where('project_id', $project->id);
    }

    private function resolveDocumentProjectId(Claim|Invoice $document): ?int
    {
        return $document->project_id
            ?: $document->quotation?->project_id
            ?: $document->contract?->quotation?->project_id
            ?: $document->changeRequest?->project_id;
    }
}
