<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClaimRequest;
use App\Http\Requests\UpdateClaimRequest;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractPaymentSchedule;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quotation;
use App\Services\ClaimInvoiceSyncService;
use App\Services\ClaimSettlementService;
use App\Services\CompanyAccountLedgerService;
use App\Support\DocumentTotals;
use App\Support\ErpOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class ClaimController extends Controller
{
    public function __construct(
        private readonly ClaimSettlementService $claimSettlementService,
        private readonly ClaimInvoiceSyncService $claimInvoiceSyncService,
        private readonly CompanyAccountLedgerService $companyAccountLedgerService,
    ) {
    }

    public function index(Request $request): Response
    {
        $visibleClientId = $this->visibleClientId();
        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $clientId = $request->integer('client_id');

        $isClientPortal = $this->isClientPortalUser();

        $claims = Claim::query()
            ->with(['client', 'quotation', 'contract', 'contractPaymentSchedule', 'companyAccount', 'invoices', 'project', 'changeRequest'])
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($claimQuery) use ($search) {
                    $claimQuery
                        ->where('claim_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('quotation', fn ($quotationQuery) => $quotationQuery
                            ->where('quotation_number', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%"))
                        ->orWhereHas('contract', fn ($contractQuery) => $contractQuery
                            ->where('contract_number', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%"))
                        ->orWhereHas('project', fn ($projectQuery) => $projectQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('changeRequest', fn ($changeRequestQuery) => $changeRequestQuery->where('cr_number', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($clientId > 0, fn ($query) => $query->where('client_id', $clientId))
            ->latest('issue_date')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Claim $claim) => [
                'id' => $claim->id,
                'claim_number' => $claim->claim_number,
                'title' => $claim->title,
                'client_name' => $claim->client?->name,
                'quotation_number' => $claim->quotation?->quotation_number,
                'contract_number' => $claim->contract?->contract_number,
                'schedule_title' => $claim->contractPaymentSchedule?->title,
                'project_name' => $claim->project?->name,
                'change_request_number' => $claim->changeRequest?->cr_number,
                'issue_date' => $claim->issue_date?->toDateString(),
                'due_date' => $claim->due_date?->toDateString(),
                'total' => (float) $claim->total,
                'paid_amount' => (float) $claim->paid_amount,
                'remaining_amount' => (float) $claim->remaining_amount,
                'currency' => $claim->currency ?: ($claim->project?->currency ?? $claim->contract?->currency ?? $claim->quotation?->currency ?? 'EGP'),
                'currency_label' => ErpOptions::labels('project_currencies')[$claim->currency ?: ($claim->project?->currency ?? $claim->contract?->currency ?? $claim->quotation?->currency ?? 'EGP')]
                    ?? ($claim->currency ?: ($claim->project?->currency ?? $claim->contract?->currency ?? $claim->quotation?->currency ?? 'EGP')),
                'status' => $claim->status,
                'status_label' => ErpOptions::labels('claim_statuses')[$claim->status] ?? $claim->status,
                'invoice_status' => $claim->invoices->first()?->status,
                'invoice_status_label' => $claim->invoices->first()
                    ? (ErpOptions::labels('invoice_statuses')[$claim->invoices->first()->status] ?? $claim->invoices->first()->status)
                    : null,
                'company_account_name' => $isClientPortal ? null : $claim->companyAccount?->name,
                'source_type' => $claim->change_request_id ? 'change_request' : ($claim->contract_id ? 'contract' : 'project'),
            ]);

        $statsBase = Claim::query()
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId));

        return Inertia::render('Claims/Index', [
            'claims' => $claims,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'client_id' => $clientId ?: '',
            ],
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'draft' => (clone $statsBase)->where('status', 'draft')->count(),
                'due' => (clone $statsBase)->where('status', 'due')->count(),
                'paid' => (clone $statsBase)->where('status', 'paid')->count(),
            ],
            'clients' => Client::query()
                ->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId))
                ->orderBy('name')
                ->get(['id', 'name']),
            'claimStatuses' => ErpOptions::select('claim_statuses'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->ensureInternalUser();

        $changeRequest = $request->integer('change_request_id')
            ? ChangeRequest::query()->with('project')->find($request->integer('change_request_id'))
            : null;
        $contract = $request->integer('contract_id')
            ? Contract::query()->with(['quotation', 'project'])->find($request->integer('contract_id'))
            : null;
        $schedule = $request->integer('contract_payment_schedule_id')
            ? ContractPaymentSchedule::query()->find($request->integer('contract_payment_schedule_id'))
            : null;
        $defaultCurrency = $this->resolveDefaultCurrency(
            $contract?->id,
            $contract?->quotation_id,
            $contract?->project?->id ?: $request->integer('project_id'),
            $changeRequest?->id,
        );

        return Inertia::render('Claims/Create', [
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'quotations' => $this->quotationOptions(),
            'contracts' => $this->contractOptions(),
            'contractPaymentSchedules' => $this->contractPaymentScheduleOptions(),
            'projects' => $this->projectOptions(),
            'changeRequests' => $this->changeRequestOptions(),
            'companyAccounts' => $this->companyAccountOptions($defaultCurrency),
            'claimStatuses' => $this->claimStatusOptions(),
            'defaults' => [
                'client_id' => $contract?->client_id ?: ($request->integer('client_id') ?: ''),
                'quotation_id' => $contract?->quotation_id ?: ($request->integer('quotation_id') ?: ''),
                'contract_id' => $contract?->id ?: '',
                'contract_payment_schedule_id' => $schedule?->id ?: '',
                'company_account_id' => '',
                'project_id' => $contract?->project?->id ?: ($request->integer('project_id') ?: ''),
                'change_request_id' => $changeRequest?->id ?: '',
                'parent_claim_id' => $request->integer('parent_claim_id') ?: '',
                'claim_number' => $this->nextClaimNumber(),
                'title' => $schedule?->title
                    ?: ($contract ? 'مطالبة عقد '.$contract->contract_number : ($changeRequest ? 'مطالبة '.$changeRequest->title : '')),
                'issue_date' => $contract?->approved_at?->toDateString()
                    ?: $contract?->contract_date?->toDateString()
                    ?: now()->toDateString(),
                'due_date' => $schedule?->due_date?->toDateString() ?: '',
                'status' => $changeRequest && ! $changeRequest->allowsClaimStatus('due')
                    ? 'draft'
                    : ($contract && ! $contract->isApprovedLike() ? 'draft' : 'due'),
            ],
        ]);
    }

    public function store(StoreClaimRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        $claim = DB::transaction(function () use ($request): Claim {
            [$payload, $items] = $this->claimPayload($request->validated());

            $claim = Claim::query()->create($payload);
            $claim->items()->createMany($items);
            $this->claimSettlementService->sync($claim->fresh());

            return $claim;
        });

        $this->portalNotifications()->notifyClientClaimIssued(
            $claim->fresh(['client', 'project']),
            $this->currentUser(),
        );

        return to_route('claims.show', $claim)->with('success', 'تم إنشاء المطالبة بنجاح.');
    }

    public function show(Claim $claim): Response
    {
        $this->ensureClientAccess($claim->client_id);
        $claim->load([
            'client',
            'quotation',
            'contract',
            'contractPaymentSchedule',
            'companyAccount',
            'project',
            'changeRequest',
            'parentClaim',
            'items',
            'invoices.companyAccount',
            'projectPayments.receipts',
            'invoiceBySchedule.companyAccount',
        ]);

        return Inertia::render('Claims/Show', [
            'claim' => $this->transformClaim($claim),
            'company' => config('erp.company'),
        ]);
    }

    public function edit(Claim $claim): Response
    {
        $this->ensureInternalUser();
        $claim->load('items');

        return Inertia::render('Claims/Edit', [
            'claim' => [
                'id' => $claim->id,
                'client_id' => $claim->client_id,
                'quotation_id' => $claim->quotation_id,
                'contract_id' => $claim->contract_id,
                'contract_payment_schedule_id' => $claim->contract_payment_schedule_id,
                'company_account_id' => $claim->company_account_id,
                'project_id' => $claim->project_id,
                'change_request_id' => $claim->change_request_id,
                'parent_claim_id' => $claim->parent_claim_id,
                'claim_number' => $claim->claim_number,
                'title' => $claim->title,
                'issue_date' => $claim->issue_date?->toDateString(),
                'due_date' => $claim->due_date?->toDateString(),
                'discount' => (float) $claim->discount,
                'tax' => (float) $claim->tax,
                'status' => $claim->status,
                'notes' => $claim->notes,
                'items' => $claim->items->map(fn ($item) => [
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ])->values(),
            ],
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'quotations' => $this->quotationOptions(),
            'contracts' => $this->contractOptions(),
            'contractPaymentSchedules' => $this->contractPaymentScheduleOptions(),
            'projects' => $this->projectOptions(),
            'changeRequests' => $this->changeRequestOptions(),
            'companyAccounts' => $this->companyAccountOptions($claim->currency, $claim->company_account_id),
            'claimStatuses' => $this->claimStatusOptions($claim),
        ]);
    }

    public function update(UpdateClaimRequest $request, Claim $claim): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $claim): void {
            [$payload, $items] = $this->claimPayload($request->validated(), $claim);

            $claim->update($payload);
            $claim->items()->delete();
            $claim->items()->createMany($items);
            $this->claimSettlementService->sync($claim->fresh());
        });

        return to_route('claims.show', $claim)->with('success', 'تم تحديث المطالبة بنجاح.');
    }

    public function destroy(Claim $claim): RedirectResponse
    {
        $this->ensureInternalUser();

        if ($claim->projectPayments()->exists() || $claim->receipts()->exists() || $claim->invoices()->exists()) {
            return to_route('claims.show', $claim)->with('error', 'لا يمكن حذف مطالبة مرتبطة بتحصيلات أو دفعات مشروع.');
        }

        $claim->delete();

        return to_route('claims.index')->with('success', 'تم حذف المطالبة بنجاح.');
    }

    public function issueInvoice(Claim $claim): RedirectResponse
    {
        $this->ensureInternalUser();

        $invoice = $this->claimInvoiceSyncService->createInvoiceFromClaim($claim);

        $this->portalNotifications()->notifyClientInvoiceIssued(
            $invoice->fresh(['client', 'project']),
            $this->currentUser(),
        );

        return to_route('invoices.show', $invoice)->with('success', 'تم إصدار الفاتورة من المطالبة وربطها بحساب التحصيل بنجاح.');
    }

    public function print(Claim $claim): View
    {
        $this->ensureClientAccess($claim->client_id);
        $claim->load([
            'client',
            'quotation',
            'contract',
            'contractPaymentSchedule',
            'companyAccount',
            'project',
            'changeRequest',
            'parentClaim',
            'items',
            'invoices.companyAccount',
            'projectPayments.receipts',
            'invoiceBySchedule.companyAccount',
        ]);

        return view('print.claim', [
            'claim' => $this->transformClaim($claim),
            'company' => config('erp.company'),
        ]);
    }

    private function claimPayload(array $validated, ?Claim $claim = null): array
    {
        $items = DocumentTotals::normalizeItems($validated['items']);
        $totals = DocumentTotals::totals(
            $items,
            (float) ($validated['discount'] ?? 0),
            (float) ($validated['tax'] ?? 0),
        );
        $changeRequestId = $validated['change_request_id'] ?? null;
        $projectId = $validated['project_id'] ?? null;
        $paidAmount = min(round((float) ($claim?->paid_amount ?? 0), 2), $totals['total']);

        return [[
            'client_id' => $validated['client_id'],
            'quotation_id' => $validated['quotation_id'] ?? null,
            'contract_id' => $validated['contract_id'] ?? null,
            'contract_payment_schedule_id' => $validated['contract_payment_schedule_id'] ?? null,
            'company_account_id' => $validated['company_account_id'] ?? null,
            'project_id' => $projectId,
            'change_request_id' => $changeRequestId,
            'parent_claim_id' => $validated['parent_claim_id'] ?? $this->resolveParentClaimId($projectId, $changeRequestId, $claim?->id),
            'claim_number' => $validated['claim_number'],
            'title' => $validated['title'],
            'issue_date' => $validated['issue_date'],
            'due_date' => $validated['due_date'] ?? null,
            'paid_amount' => $paidAmount,
            'remaining_amount' => DocumentTotals::dueAmount($totals['total'], $paidAmount),
            'currency' => $this->resolveClaimCurrency($validated, $claim),
            'status' => DocumentTotals::claimStatus(
                $validated['due_date'] ?? null,
                $this->manualClaimStatus($validated['status']),
            ),
            'notes' => $validated['notes'] ?? null,
            'created_by' => $claim?->created_by ?: $this->currentUser()?->id,
            'updated_by' => $this->currentUser()?->id,
            ...$totals,
        ], $items];
    }

    private function transformClaim(Claim $claim): array
    {
        $claim->loadMissing(['companyAccount', 'invoices.companyAccount', 'projectPayments.receipts', 'invoiceBySchedule.companyAccount']);

        $currency = $claim->currency ?: ($claim->project?->currency ?? $claim->contract?->currency ?? $claim->quotation?->currency ?? 'EGP');
        $settlement = $this->claimSettlementService->summarize($claim);
        $isClientPortal = $this->isClientPortalUser();
        $linkedInvoices = $claim->invoices->isNotEmpty()
            ? $claim->invoices
            : collect($claim->invoiceBySchedule ? [$claim->invoiceBySchedule] : []);

        return [
            'id' => $claim->id,
            'claim_number' => $claim->claim_number,
            'title' => $claim->title,
            'issue_date' => $claim->issue_date?->toDateString(),
            'due_date' => $claim->due_date?->toDateString(),
            'subtotal' => (float) $claim->subtotal,
            'discount' => (float) $claim->discount,
            'tax' => (float) $claim->tax,
            'total' => (float) $claim->total,
            'paid_amount' => (float) $settlement['collected_amount'],
            'remaining_amount' => (float) $settlement['remaining_amount'],
            'currency' => $currency,
            'currency_label' => ErpOptions::labels('project_currencies')[$currency] ?? $currency,
            'status' => $claim->status,
            'status_label' => ErpOptions::labels('claim_statuses')[$claim->status] ?? $claim->status,
            'notes' => $claim->notes,
            'settlement_source' => $settlement['settlement_source'],
            'linked_payments_count' => $settlement['linked_payments_count'],
            'linked_receipts_count' => $settlement['linked_receipts_count'],
            'client' => [
                'id' => $claim->client?->id,
                'name' => $claim->client?->name,
                'company_name' => $claim->client?->company_name,
                'phone' => $claim->client?->phone,
                'email' => $claim->client?->email,
            ],
            'quotation' => $claim->quotation
                ? [
                    'id' => $claim->quotation->id,
                    'quotation_number' => $claim->quotation->quotation_number,
                    'title' => $claim->quotation->title,
                    'show_url' => route('quotations.show', $claim->quotation),
                ]
                : null,
            'contract' => $claim->contract
                ? [
                    'id' => $claim->contract->id,
                    'contract_number' => $claim->contract->contract_number,
                    'title' => $claim->contract->title,
                    'status' => $claim->contract->status,
                    'status_label' => ErpOptions::labels('contract_statuses')[$claim->contract->status] ?? $claim->contract->status,
                    'show_url' => route('contracts.show', $claim->contract),
                ]
                : null,
            'contract_payment_schedule' => $claim->contractPaymentSchedule
                ? [
                    'id' => $claim->contractPaymentSchedule->id,
                    'title' => $claim->contractPaymentSchedule->title,
                    'payment_type_label' => ErpOptions::labels('contract_payment_types')[$claim->contractPaymentSchedule->payment_type] ?? $claim->contractPaymentSchedule->payment_type,
                    'due_date' => $claim->contractPaymentSchedule->due_date?->toDateString(),
                ]
                : null,
            'project' => [
                'id' => $claim->project?->id,
                'name' => $claim->project?->name,
                'status' => $claim->project?->status,
                'status_label' => $claim->project ? (ErpOptions::labels('project_statuses')[$claim->project->status] ?? $claim->project->status) : null,
            ],
            'change_request' => $claim->changeRequest
                ? [
                    'id' => $claim->changeRequest->id,
                    'cr_number' => $claim->changeRequest->cr_number,
                    'title' => $claim->changeRequest->title,
                    'status' => $claim->changeRequest->status,
                    'status_label' => ErpOptions::labels('change_request_statuses')[$claim->changeRequest->status] ?? $claim->changeRequest->status,
                    'show_url' => route('change-requests.show', $claim->changeRequest),
                ]
                : null,
            'parent_claim' => $claim->parentClaim
                ? [
                    'id' => $claim->parentClaim->id,
                    'claim_number' => $claim->parentClaim->claim_number,
                    'show_url' => route('claims.show', $claim->parentClaim),
                ]
                : null,
            'company_account' => (! $isClientPortal && $claim->companyAccount)
                ? [
                    'id' => $claim->companyAccount->id,
                    'name' => $claim->companyAccount->name,
                    'account_type' => $claim->companyAccount->account_type,
                    'account_type_label' => ErpOptions::labels('company_account_types')[$claim->companyAccount->account_type] ?? $claim->companyAccount->account_type,
                    'beneficiary_name' => $claim->companyAccount->beneficiary_name,
                    'bank_name' => $claim->companyAccount->bank_name,
                    'account_number' => $claim->companyAccount->account_number,
                    'iban' => $claim->companyAccount->iban,
                    'currency' => $claim->companyAccount->currency,
                    'currency_label' => ErpOptions::labels('project_currencies')[$claim->companyAccount->currency] ?? $claim->companyAccount->currency,
                    'notes' => $claim->companyAccount->notes,
                ]
                : null,
            'invoices' => $linkedInvoices->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'title' => $invoice->title,
                'status' => $invoice->status,
                'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
                'paid_amount' => (float) $invoice->paid_amount,
                'due_amount' => (float) $invoice->due_amount,
                'show_url' => route('invoices.show', $invoice),
                'company_account_name' => $isClientPortal ? null : $invoice->companyAccount?->name,
            ])->values(),
            'items' => $claim->items->map(fn ($item) => [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total' => (float) $item->total,
            ])->values(),
            'source_type' => $claim->change_request_id ? 'change_request' : ($claim->contract_id ? 'contract' : 'project'),
            'print_url' => route('claims.print', $claim),
            'issue_invoice_url' => $isClientPortal ? null : route('claims.issue-invoice', $claim),
        ];
    }

    private function resolveParentClaimId(?int $projectId, ?int $changeRequestId, ?int $ignoreId = null): ?int
    {
        if (! $projectId || ! $changeRequestId) {
            return null;
        }

        return Claim::query()
            ->where('project_id', $projectId)
            ->whereNull('change_request_id')
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->latest('issue_date')
            ->value('id');
    }

    private function projectOptions(): array
    {
        return Project::query()
            ->with('client:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'client_id' => $project->client_id,
                'client_name' => $project->client?->name,
                'name' => $project->name,
                'status' => $project->status,
                'status_label' => ErpOptions::labels('project_statuses')[$project->status] ?? $project->status,
                'currency' => $project->currency ?? 'EGP',
            ])
            ->values()
            ->all();
    }

    private function quotationOptions(): array
    {
        return Quotation::query()
            ->with('client:id,name')
            ->latest('issue_date')
            ->get()
            ->map(fn (Quotation $quotation) => [
                'id' => $quotation->id,
                'client_id' => $quotation->client_id,
                'client_name' => $quotation->client?->name,
                'quotation_number' => $quotation->quotation_number,
                'title' => $quotation->title,
                'currency' => $quotation->currency ?: 'EGP',
                'status' => $quotation->status,
                'status_label' => ErpOptions::labels('quotation_statuses')[$quotation->status] ?? $quotation->status,
            ])
            ->values()
            ->all();
    }

    private function contractOptions(): array
    {
        return Contract::query()
            ->with(['client:id,name', 'project:id,contract_id'])
            ->latest('contract_date')
            ->get()
            ->map(fn (Contract $contract) => [
                'id' => $contract->id,
                'client_id' => $contract->client_id,
                'quotation_id' => $contract->quotation_id,
                'project_id' => $contract->project?->id,
                'client_name' => $contract->client?->name,
                'contract_number' => $contract->contract_number,
                'title' => $contract->title,
                'currency' => $contract->currency ?: 'EGP',
                'status' => $contract->status,
                'status_label' => ErpOptions::labels('contract_statuses')[$contract->status] ?? $contract->status,
            ])
            ->values()
            ->all();
    }

    private function contractPaymentScheduleOptions(): array
    {
        return ContractPaymentSchedule::query()
            ->with('contract:id,client_id,quotation_id,contract_number')
            ->orderBy('due_date')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (ContractPaymentSchedule $schedule) => [
                'id' => $schedule->id,
                'contract_id' => $schedule->contract_id,
                'client_id' => $schedule->contract?->client_id,
                'quotation_id' => $schedule->contract?->quotation_id,
                'contract_number' => $schedule->contract?->contract_number,
                'title' => $schedule->title,
                'amount' => (float) $schedule->amount,
                'status' => $schedule->status,
                'status_label' => ErpOptions::labels('contract_payment_schedule_statuses')[$schedule->status] ?? $schedule->status,
                'due_date' => $schedule->due_date?->toDateString(),
            ])
            ->values()
            ->all();
    }

    private function changeRequestOptions(): array
    {
        return ChangeRequest::query()
            ->with('project:id,client_id,name')
            ->latest('request_date')
            ->get()
            ->map(fn (ChangeRequest $changeRequest) => [
                'id' => $changeRequest->id,
                'project_id' => $changeRequest->project_id,
                'client_id' => $changeRequest->project?->client_id,
                'cr_number' => $changeRequest->cr_number,
                'title' => $changeRequest->title,
                'currency' => $changeRequest->project?->currency ?: 'EGP',
                'status' => $changeRequest->status,
                'status_label' => ErpOptions::labels('change_request_statuses')[$changeRequest->status] ?? $changeRequest->status,
            ])
            ->values()
            ->all();
    }

    private function companyAccountOptions(?string $currency = null, ?int $selectedId = null): array
    {
        return $this->companyAccountLedgerService->selectionOptions($currency, $selectedId);
    }

    private function claimStatusOptions(?Claim $claim = null): array
    {
        $allowed = ['draft', 'due', 'cancelled'];
        $currentStatus = $claim?->status;

        if ($currentStatus && ! in_array($currentStatus, $allowed, true)) {
            $allowed[] = $currentStatus;
        }

        return collect(ErpOptions::select('claim_statuses'))
            ->filter(fn (array $option) => in_array($option['value'], $allowed, true))
            ->values()
            ->all();
    }

    private function nextClaimNumber(): string
    {
        $prefix = 'CLM-'.now()->format('Ymd');
        $sequence = Claim::query()
            ->where('claim_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }

    private function resolveClaimCurrency(array $validated, ?Claim $claim = null): string
    {
        return $this->documentCurrency(
            $validated['contract_id'] ?? $claim?->contract_id,
            $validated['quotation_id'] ?? $claim?->quotation_id,
            $validated['project_id'] ?? $claim?->project_id,
            $validated['change_request_id'] ?? $claim?->change_request_id,
            $claim?->currency,
        );
    }

    private function documentCurrency(?int $contractId, ?int $quotationId, ?int $projectId, ?int $changeRequestId, ?string $fallback = null): string
    {
        if ($contractId) {
            $currency = Contract::query()->whereKey($contractId)->value('currency');

            if ($currency) {
                return $currency;
            }
        }

        if ($quotationId) {
            $currency = Quotation::query()->whereKey($quotationId)->value('currency');

            if ($currency) {
                return $currency;
            }
        }

        if ($projectId) {
            $currency = Project::query()->whereKey($projectId)->value('currency');

            if ($currency) {
                return $currency;
            }
        }

        if ($changeRequestId) {
            $currency = ChangeRequest::query()
                ->with('project:id,currency')
                ->find($changeRequestId)?->project?->currency;

            if ($currency) {
                return $currency;
            }
        }

        return $fallback ?: 'EGP';
    }

    private function manualClaimStatus(?string $status): string
    {
        return in_array($status, ['draft', 'invoiced', 'cancelled'], true) ? $status : 'due';
    }

    private function resolveDefaultCurrency(?int $contractId, ?int $quotationId, ?int $projectId, ?int $changeRequestId): string
    {
        return $this->documentCurrency($contractId, $quotationId, $projectId, $changeRequestId, 'EGP');
    }
}
