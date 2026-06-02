<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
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

class InvoiceController extends Controller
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

        $invoices = Invoice::query()
            ->with(['client', 'claim', 'claimBySchedule', 'quotation', 'contract', 'contractPaymentSchedule', 'companyAccount', 'project', 'changeRequest'])
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($invoiceQuery) use ($search) {
                    $invoiceQuery
                        ->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('claim', fn ($claimQuery) => $claimQuery
                            ->where('claim_number', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%"))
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
            ->through(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'title' => $invoice->title,
                'client_name' => $invoice->client?->name,
                'claim_number' => $invoice->claim?->claim_number ?: $invoice->claimBySchedule?->claim_number,
                'quotation_number' => $invoice->quotation?->quotation_number,
                'contract_number' => $invoice->contract?->contract_number,
                'schedule_title' => $invoice->contractPaymentSchedule?->title,
                'project_name' => $invoice->project?->name,
                'change_request_number' => $invoice->changeRequest?->cr_number,
                'issue_date' => $invoice->issue_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'total' => (float) $invoice->total,
                'paid_amount' => (float) $invoice->paid_amount,
                'due_amount' => (float) $invoice->due_amount,
                'currency' => $invoice->currency ?: ($invoice->project?->currency ?? $invoice->contract?->currency ?? $invoice->quotation?->currency ?? 'EGP'),
                'currency_label' => ErpOptions::labels('project_currencies')[$invoice->currency ?: ($invoice->project?->currency ?? $invoice->contract?->currency ?? $invoice->quotation?->currency ?? 'EGP')]
                    ?? ($invoice->currency ?: ($invoice->project?->currency ?? $invoice->contract?->currency ?? $invoice->quotation?->currency ?? 'EGP')),
                'status' => $invoice->status,
                'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
                'company_account_name' => $isClientPortal ? null : $invoice->companyAccount?->name,
                'source_type' => $invoice->change_request_id ? 'change_request' : ($invoice->contract_id ? 'contract' : 'project'),
            ]);

        $statsBase = Invoice::query()
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId));

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'client_id' => $clientId ?: '',
            ],
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'paid' => (clone $statsBase)->where('status', 'paid')->count(),
                'overdue' => (clone $statsBase)->where('status', 'overdue')->count(),
                'contracts' => (clone $statsBase)->whereNotNull('contract_id')->count(),
            ],
            'clients' => Client::query()->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId))->orderBy('name')->get(['id', 'name']),
            'invoiceStatuses' => ErpOptions::select('invoice_statuses'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->ensureInternalUser();

        $changeRequest = $request->integer('change_request_id')
            ? ChangeRequest::query()->find($request->integer('change_request_id'))
            : null;
        $contract = $request->integer('contract_id')
            ? Contract::query()->with(['quotation', 'project'])->find($request->integer('contract_id'))
            : null;
        $schedule = $request->integer('contract_payment_schedule_id')
            ? ContractPaymentSchedule::query()->find($request->integer('contract_payment_schedule_id'))
            : null;
        $claim = $request->integer('claim_id')
            ? Claim::query()->with(['items', 'companyAccount', 'project', 'contract'])->find($request->integer('claim_id'))
            : null;
        $defaultCurrency = $claim?->currency
            ?: $contract?->currency
            ?: $contract?->project?->currency
            ?: 'EGP';

        return Inertia::render('Invoices/Create', [
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'claims' => $this->claimOptions(),
            'quotations' => $this->quotationOptions(),
            'contracts' => $this->contractOptions(),
            'contractPaymentSchedules' => $this->contractPaymentScheduleOptions(),
            'projects' => $this->projectOptions(),
            'changeRequests' => $this->changeRequestOptions(),
            'companyAccounts' => $this->companyAccountOptions($defaultCurrency, $claim?->company_account_id),
            'invoiceStatuses' => ErpOptions::select('invoice_statuses'),
            'defaults' => [
                'client_id' => $claim?->client_id ?: ($contract?->client_id ?: ($request->integer('client_id') ?: '')),
                'claim_id' => $claim?->id ?: '',
                'quotation_id' => $claim?->quotation_id ?: ($contract?->quotation_id ?: ($request->integer('quotation_id') ?: '')),
                'contract_id' => $claim?->contract_id ?: ($contract?->id ?: ''),
                'contract_payment_schedule_id' => $claim?->contract_payment_schedule_id ?: ($schedule?->id ?: ''),
                'company_account_id' => $claim?->company_account_id ?: '',
                'project_id' => $claim?->project_id ?: ($contract?->project?->id ?: ($request->integer('project_id') ?: '')),
                'change_request_id' => $claim?->change_request_id ?: ($changeRequest?->id ?: ''),
                'parent_invoice_id' => $request->integer('parent_invoice_id') ?: '',
                'invoice_number' => $this->nextInvoiceNumber(),
                'title' => $claim?->title ?: $schedule?->title
                    ?: ($contract ? 'فاتورة عقد '.$contract->contract_number : ($changeRequest ? 'فاتورة '.$changeRequest->title : '')),
                'issue_date' => $contract?->approved_at?->toDateString()
                    ?: $contract?->contract_date?->toDateString()
                    ?: now()->toDateString(),
                'due_date' => $claim?->due_date?->toDateString() ?: ($schedule?->due_date?->toDateString() ?: ''),
                'status' => $contract && ! $contract->isApprovedLike() ? 'draft' : 'issued',
                'discount' => (float) ($claim?->discount ?? 0),
                'tax' => (float) ($claim?->tax ?? 0),
                'items' => $claim?->items?->map(fn ($item) => [
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ])->values()->all(),
            ],
        ]);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        $invoice = DB::transaction(function () use ($request): Invoice {
            [$payload, $items] = $this->invoicePayload($request->validated());

            $invoice = Invoice::query()->create($payload);
            $invoice->items()->createMany($items);
            $this->claimInvoiceSyncService->syncInvoicePaymentStatus($invoice->fresh(['claim', 'receipts']));

            return $invoice;
        });

        $this->portalNotifications()->notifyClientInvoiceIssued(
            $invoice->fresh(['client', 'project']),
            $this->currentUser(),
        );

        return to_route('invoices.show', $invoice)->with('success', 'تم إنشاء الفاتورة بنجاح.');
    }

    public function show(Invoice $invoice): Response
    {
        $this->ensureClientAccess($invoice->client_id);
        $invoice->load(['client', 'claim.companyAccount', 'quotation', 'contract', 'contractPaymentSchedule', 'companyAccount', 'claimBySchedule.companyAccount', 'project', 'changeRequest', 'parentInvoice', 'items']);

        return Inertia::render('Invoices/Show', [
            'invoice' => $this->transformInvoice($invoice),
            'company' => config('erp.company'),
        ]);
    }

    public function edit(Invoice $invoice): Response
    {
        $this->ensureInternalUser();
        $invoice->load('items');

        return Inertia::render('Invoices/Edit', [
            'invoice' => [
                'id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'claim_id' => $invoice->claim_id,
                'quotation_id' => $invoice->quotation_id,
                'contract_id' => $invoice->contract_id,
                'contract_payment_schedule_id' => $invoice->contract_payment_schedule_id,
                'company_account_id' => $invoice->company_account_id,
                'project_id' => $invoice->project_id,
                'change_request_id' => $invoice->change_request_id,
                'parent_invoice_id' => $invoice->parent_invoice_id,
                'invoice_number' => $invoice->invoice_number,
                'title' => $invoice->title,
                'issue_date' => $invoice->issue_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'discount' => (float) $invoice->discount,
                'tax' => (float) $invoice->tax,
                'paid_amount' => (float) $invoice->paid_amount,
                'status' => $invoice->status,
                'notes' => $invoice->notes,
                'items' => $invoice->items->map(fn ($item) => [
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ])->values(),
            ],
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'claims' => $this->claimOptions(),
            'quotations' => $this->quotationOptions(),
            'contracts' => $this->contractOptions(),
            'contractPaymentSchedules' => $this->contractPaymentScheduleOptions(),
            'projects' => $this->projectOptions(),
            'changeRequests' => $this->changeRequestOptions(),
            'companyAccounts' => $this->companyAccountOptions($invoice->currency, $invoice->company_account_id),
            'invoiceStatuses' => ErpOptions::select('invoice_statuses'),
        ]);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $invoice): void {
            [$payload, $items] = $this->invoicePayload($request->validated(), $invoice);

            $invoice->update($payload);
            $invoice->items()->delete();
            $invoice->items()->createMany($items);
            $this->claimInvoiceSyncService->syncInvoicePaymentStatus($invoice->fresh(['claim', 'receipts']));
        });

        return to_route('invoices.show', $invoice)->with('success', 'تم تحديث الفاتورة بنجاح.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $this->ensureInternalUser();
        $claim = $invoice->claim ?: $invoice->claimBySchedule;
        $invoice->delete();

        if ($claim) {
            $this->claimInvoiceSyncService->syncClaimStatusFromInvoices($claim);
        }

        return to_route('invoices.index')->with('success', 'تم حذف الفاتورة بنجاح.');
    }

    public function print(Invoice $invoice): View
    {
        $this->ensureClientAccess($invoice->client_id);
        $invoice->load(['client', 'claim.companyAccount', 'quotation', 'contract', 'contractPaymentSchedule', 'companyAccount', 'claimBySchedule.companyAccount', 'project', 'changeRequest', 'parentInvoice', 'items']);

        return view('print.invoice', [
            'invoice' => $this->transformInvoice($invoice),
            'company' => config('erp.company'),
        ]);
    }

    private function invoicePayload(array $validated, ?Invoice $invoice = null): array
    {
        $items = DocumentTotals::normalizeItems($validated['items']);
        $totals = DocumentTotals::totals(
            $items,
            (float) ($validated['discount'] ?? 0),
            (float) ($validated['tax'] ?? 0),
        );
        $paidAmount = min(round((float) ($validated['paid_amount'] ?? 0), 2), $totals['total']);
        $changeRequestId = $validated['change_request_id'] ?? null;
        $projectId = $validated['project_id'] ?? null;

        return [[
            'client_id' => $validated['client_id'],
            'claim_id' => $validated['claim_id'] ?? null,
            'quotation_id' => $validated['quotation_id'] ?? null,
            'contract_id' => $validated['contract_id'] ?? null,
            'contract_payment_schedule_id' => $validated['contract_payment_schedule_id'] ?? null,
            'company_account_id' => $this->resolveInvoiceCompanyAccountId($validated, $invoice),
            'project_id' => $projectId,
            'change_request_id' => $changeRequestId,
            'parent_invoice_id' => $validated['parent_invoice_id'] ?? $this->resolveParentInvoiceId($projectId, $changeRequestId, $invoice?->id),
            'invoice_number' => $validated['invoice_number'],
            'title' => $validated['title'],
            'issue_date' => $validated['issue_date'],
            'due_date' => $validated['due_date'] ?? null,
            'paid_amount' => $paidAmount,
            'due_amount' => DocumentTotals::dueAmount($totals['total'], $paidAmount),
            'currency' => $this->resolveInvoiceCurrency($validated, $invoice),
            'status' => DocumentTotals::invoiceStatus(
                $totals['total'],
                $paidAmount,
                $validated['due_date'] ?? null,
                $validated['status'],
            ),
            'notes' => $validated['notes'] ?? null,
            'created_by' => $invoice?->created_by ?: $this->currentUser()?->id,
            'updated_by' => $this->currentUser()?->id,
            ...$totals,
        ], $items];
    }

    private function transformInvoice(Invoice $invoice): array
    {
        $invoice->loadMissing(['companyAccount', 'claim.companyAccount', 'claimBySchedule.companyAccount']);

        $currency = $invoice->currency ?: ($invoice->project?->currency ?? $invoice->contract?->currency ?? $invoice->quotation?->currency ?? 'EGP');
        $linkedClaim = $invoice->claim ?: $invoice->claimBySchedule;
        $settlementAccount = $invoice->companyAccount ?: $linkedClaim?->companyAccount;
        $isClientPortal = $this->isClientPortalUser();

        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'title' => $invoice->title,
            'issue_date' => $invoice->issue_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'subtotal' => (float) $invoice->subtotal,
            'discount' => (float) $invoice->discount,
            'tax' => (float) $invoice->tax,
            'total' => (float) $invoice->total,
            'paid_amount' => (float) $invoice->paid_amount,
            'due_amount' => (float) $invoice->due_amount,
            'currency' => $currency,
            'currency_label' => ErpOptions::labels('project_currencies')[$currency] ?? $currency,
            'status' => $invoice->status,
            'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
            'notes' => $invoice->notes,
            'claim' => $linkedClaim
                ? [
                    'id' => $linkedClaim->id,
                    'claim_number' => $linkedClaim->claim_number,
                    'title' => $linkedClaim->title,
                    'status' => $linkedClaim->status,
                    'status_label' => ErpOptions::labels('claim_statuses')[$linkedClaim->status] ?? $linkedClaim->status,
                    'show_url' => route('claims.show', $linkedClaim),
                ]
                : null,
            'client' => [
                'id' => $invoice->client?->id,
                'name' => $invoice->client?->name,
                'company_name' => $invoice->client?->company_name,
                'phone' => $invoice->client?->phone,
                'email' => $invoice->client?->email,
            ],
            'quotation' => $invoice->quotation
                ? [
                    'id' => $invoice->quotation->id,
                    'quotation_number' => $invoice->quotation->quotation_number,
                    'title' => $invoice->quotation->title,
                    'show_url' => route('quotations.show', $invoice->quotation),
                ]
                : null,
            'contract' => $invoice->contract
                ? [
                    'id' => $invoice->contract->id,
                    'contract_number' => $invoice->contract->contract_number,
                    'title' => $invoice->contract->title,
                    'status' => $invoice->contract->status,
                    'status_label' => ErpOptions::labels('contract_statuses')[$invoice->contract->status] ?? $invoice->contract->status,
                    'show_url' => route('contracts.show', $invoice->contract),
                ]
                : null,
            'contract_payment_schedule' => $invoice->contractPaymentSchedule
                ? [
                    'id' => $invoice->contractPaymentSchedule->id,
                    'title' => $invoice->contractPaymentSchedule->title,
                    'payment_type_label' => ErpOptions::labels('contract_payment_types')[$invoice->contractPaymentSchedule->payment_type] ?? $invoice->contractPaymentSchedule->payment_type,
                    'due_date' => $invoice->contractPaymentSchedule->due_date?->toDateString(),
                ]
                : null,
            'project' => [
                'id' => $invoice->project?->id,
                'name' => $invoice->project?->name,
            ],
            'change_request' => $invoice->changeRequest
                ? [
                    'id' => $invoice->changeRequest->id,
                    'cr_number' => $invoice->changeRequest->cr_number,
                    'title' => $invoice->changeRequest->title,
                    'show_url' => route('change-requests.show', $invoice->changeRequest),
                ]
                : null,
            'parent_invoice' => $invoice->parentInvoice
                ? [
                    'id' => $invoice->parentInvoice->id,
                    'invoice_number' => $invoice->parentInvoice->invoice_number,
                    'show_url' => route('invoices.show', $invoice->parentInvoice),
                ]
                : null,
            'company_account' => (! $isClientPortal && $settlementAccount)
                ? [
                    'id' => $settlementAccount->id,
                    'name' => $settlementAccount->name,
                    'account_type' => $settlementAccount->account_type,
                    'account_type_label' => ErpOptions::labels('company_account_types')[$settlementAccount->account_type] ?? $settlementAccount->account_type,
                    'beneficiary_name' => $settlementAccount->beneficiary_name,
                    'bank_name' => $settlementAccount->bank_name,
                    'account_number' => $settlementAccount->account_number,
                    'iban' => $settlementAccount->iban,
                    'currency' => $settlementAccount->currency,
                    'currency_label' => ErpOptions::labels('project_currencies')[$settlementAccount->currency] ?? $settlementAccount->currency,
                    'notes' => $settlementAccount->notes,
                ]
                : null,
            'items' => $invoice->items->map(fn ($item) => [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total' => (float) $item->total,
            ])->values(),
            'source_type' => $invoice->change_request_id ? 'change_request' : ($invoice->contract_id ? 'contract' : 'project'),
            'print_url' => route('invoices.print', $invoice),
        ];
    }

    private function claimOptions(): array
    {
        return Claim::query()
            ->with(['client:id,name', 'project:id,name,currency'])
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->latest('issue_date')
            ->get()
            ->map(fn (Claim $claim) => [
                'id' => $claim->id,
                'client_id' => $claim->client_id,
                'client_name' => $claim->client?->name,
                'quotation_id' => $claim->quotation_id,
                'contract_id' => $claim->contract_id,
                'contract_payment_schedule_id' => $claim->contract_payment_schedule_id,
                'company_account_id' => $claim->company_account_id,
                'project_id' => $claim->project_id,
                'change_request_id' => $claim->change_request_id,
                'claim_number' => $claim->claim_number,
                'title' => $claim->title,
                'total' => (float) $claim->total,
                'currency' => $claim->currency ?: ($claim->project?->currency ?? 'EGP'),
                'status' => $claim->status,
                'status_label' => ErpOptions::labels('claim_statuses')[$claim->status] ?? $claim->status,
            ])
            ->values()
            ->all();
    }

    private function companyAccountOptions(?string $currency = null, ?int $selectedId = null): array
    {
        return $this->companyAccountLedgerService->selectionOptions($currency, $selectedId);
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
                'status' => $changeRequest->status,
                'status_label' => ErpOptions::labels('change_request_statuses')[$changeRequest->status] ?? $changeRequest->status,
            ])
            ->values()
            ->all();
    }

    private function resolveParentInvoiceId(?int $projectId, ?int $changeRequestId, ?int $ignoreId = null): ?int
    {
        if (! $projectId || ! $changeRequestId) {
            return null;
        }

        return Invoice::query()
            ->where('project_id', $projectId)
            ->whereNull('change_request_id')
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->latest('issue_date')
            ->value('id');
    }

    private function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ymd');
        $sequence = Invoice::query()
            ->where('invoice_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }

    private function resolveInvoiceCurrency(array $validated, ?Invoice $invoice = null): string
    {
        $claimId = $validated['claim_id'] ?? $invoice?->claim_id;

        if ($claimId) {
            $currency = Claim::query()->whereKey($claimId)->value('currency');

            if ($currency) {
                return $currency;
            }
        }

        return $this->documentCurrency(
            $validated['contract_id'] ?? $invoice?->contract_id,
            $validated['quotation_id'] ?? $invoice?->quotation_id,
            $validated['project_id'] ?? $invoice?->project_id,
            $validated['change_request_id'] ?? $invoice?->change_request_id,
            $invoice?->currency,
        );
    }

    private function resolveInvoiceCompanyAccountId(array $validated, ?Invoice $invoice = null): ?int
    {
        if (! empty($validated['company_account_id'])) {
            return (int) $validated['company_account_id'];
        }

        $claimId = $validated['claim_id'] ?? $invoice?->claim_id;

        if ($claimId) {
            $accountId = Claim::query()->whereKey($claimId)->value('company_account_id');

            if ($accountId) {
                return (int) $accountId;
            }
        }

        $scheduleId = $validated['contract_payment_schedule_id'] ?? $invoice?->contract_payment_schedule_id;

        if ($scheduleId) {
            $accountId = Claim::query()
                ->where('contract_payment_schedule_id', $scheduleId)
                ->latest('issue_date')
                ->value('company_account_id');

            if ($accountId) {
                return (int) $accountId;
            }
        }

        return $invoice?->company_account_id;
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
}
