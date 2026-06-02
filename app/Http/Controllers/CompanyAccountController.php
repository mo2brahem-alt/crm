<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCompanyAccountRequest;
use App\Http\Requests\UpdateCompanyAccountRequest;
use App\Models\Claim;
use App\Models\Client;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountTransaction;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Services\CompanyAccountLedgerService;
use App\Support\ErpOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyAccountController extends Controller
{
    public function __construct(
        private readonly CompanyAccountLedgerService $companyAccountLedgerService,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->ensureInternalUser();

        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $currency = trim((string) $request->string('currency'));

        $accounts = CompanyAccount::query()
            ->withCount(['transactions', 'claims', 'receipts'])
            ->withMax('transactions as last_transaction_date', 'transaction_date')
            ->when($search !== '', fn ($query) => $query->where(function ($innerQuery) use ($search) {
                $innerQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('beneficiary_name', 'like', "%{$search}%")
                    ->orWhere('account_number', 'like', "%{$search}%")
                    ->orWhere('iban', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($currency !== '', fn ($query) => $query->where('currency', $currency))
            ->orderByRaw("case when status = 'active' then 0 when status = 'suspended' then 1 else 2 end")
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (CompanyAccount $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'account_type' => $account->account_type,
                'account_type_label' => ErpOptions::labels('company_account_types')[$account->account_type] ?? $account->account_type,
                'beneficiary_name' => $account->beneficiary_name,
                'bank_name' => $account->bank_name,
                'currency' => $account->currency,
                'currency_label' => ErpOptions::labels('project_currencies')[$account->currency] ?? $account->currency,
                'opening_balance' => (float) $account->opening_balance,
                'current_balance' => (float) $account->current_balance,
                'status' => $account->status,
                'status_label' => ErpOptions::labels('company_account_statuses')[$account->status] ?? $account->status,
                'transactions_count' => (int) $account->transactions_count,
                'claims_count' => (int) $account->claims_count,
                'receipts_count' => (int) $account->receipts_count,
                'last_transaction_date' => $account->last_transaction_date,
                'show_url' => route('company-accounts.show', $account),
                'edit_url' => route('company-accounts.edit', $account),
            ]);

        $statsBase = CompanyAccount::query();

        return Inertia::render('CompanyAccounts/Index', [
            'accounts' => $accounts,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'currency' => $currency,
            ],
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'active' => (clone $statsBase)->where('status', 'active')->count(),
                'suspended' => (clone $statsBase)->where('status', 'suspended')->count(),
                'closed' => (clone $statsBase)->where('status', 'closed')->count(),
            ],
            'accountTypes' => ErpOptions::select('company_account_types'),
            'accountStatuses' => ErpOptions::select('company_account_statuses'),
            'currencies' => ErpOptions::select('project_currencies'),
        ]);
    }

    public function create(): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('CompanyAccounts/Create', [
            'accountTypes' => ErpOptions::select('company_account_types'),
            'accountStatuses' => ErpOptions::select('company_account_statuses'),
            'currencies' => ErpOptions::select('project_currencies'),
            'defaults' => [
                'status' => 'active',
                'currency' => 'EGP',
                'opening_balance' => 0,
            ],
        ]);
    }

    public function store(StoreCompanyAccountRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        $account = $this->companyAccountLedgerService->createAccount(
            $request->validated(),
            $this->currentUser()?->id,
        );

        return to_route('company-accounts.show', $account)->with('success', 'تم إنشاء حساب الشركة بنجاح.');
    }

    public function show(Request $request, CompanyAccount $companyAccount): Response
    {
        $this->ensureInternalUser();

        $search = trim((string) $request->string('search'));
        $clientId = $request->integer('client_id');
        $projectId = $request->integer('project_id');
        $transactionType = trim((string) $request->string('transaction_type'));
        $claimStatus = trim((string) $request->string('claim_status'));
        $fromDate = trim((string) $request->string('from_date'));
        $toDate = trim((string) $request->string('to_date'));

        $transactionsQuery = CompanyAccountTransaction::query()
            ->where('company_account_id', $companyAccount->id)
            ->with(['client', 'project', 'claim', 'invoice', 'receipt', 'creator'])
            ->when($search !== '', fn ($query) => $query->where(function ($innerQuery) use ($search) {
                $innerQuery
                    ->where('description', 'like', "%{$search}%")
                    ->orWhere('reference_type', 'like', "%{$search}%");
            }))
            ->when($clientId > 0, fn ($query) => $query->where('client_id', $clientId))
            ->when($projectId > 0, fn ($query) => $query->where('project_id', $projectId))
            ->when($transactionType !== '', fn ($query) => $query->where('transaction_type', $transactionType))
            ->when($claimStatus !== '', fn ($query) => $query->whereHas('claim', fn ($claimQuery) => $claimQuery->where('status', $claimStatus)))
            ->when($fromDate !== '', fn ($query) => $query->whereDate('transaction_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($query) => $query->whereDate('transaction_date', '<=', $toDate));

        $claimsQuery = Claim::query()
            ->where('company_account_id', $companyAccount->id)
            ->with(['client', 'project', 'quotation.project', 'contract.project', 'contract.quotation.project', 'changeRequest.project'])
            ->when($search !== '', fn ($query) => $query->where(function ($innerQuery) use ($search) {
                $innerQuery
                    ->where('claim_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            }))
            ->when($clientId > 0, fn ($query) => $query->where('client_id', $clientId))
            ->when($claimStatus !== '', fn ($query) => $query->where('status', $claimStatus))
            ->when($fromDate !== '', fn ($query) => $query->whereDate('issue_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($query) => $query->whereDate('issue_date', '<=', $toDate))
            ->when($projectId > 0, function ($query) use ($projectId) {
                $query->where(function ($projectQuery) use ($projectId) {
                    $projectQuery
                        ->where('project_id', $projectId)
                        ->orWhereHas('quotation', fn ($quotationQuery) => $quotationQuery->where('project_id', $projectId))
                        ->orWhereHas('contract.project', fn ($contractProjectQuery) => $contractProjectQuery->whereKey($projectId))
                        ->orWhereHas('contract.quotation', fn ($contractQuotationQuery) => $contractQuotationQuery->where('project_id', $projectId))
                        ->orWhereHas('changeRequest', fn ($changeRequestQuery) => $changeRequestQuery->where('project_id', $projectId));
                });
            });

        $receiptsQuery = PaymentReceipt::query()
            ->where('company_account_id', $companyAccount->id)
            ->with(['client', 'project', 'claim', 'invoice'])
            ->when($search !== '', fn ($query) => $query->where(function ($innerQuery) use ($search) {
                $innerQuery
                    ->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            }))
            ->when($clientId > 0, fn ($query) => $query->where('client_id', $clientId))
            ->when($projectId > 0, fn ($query) => $query->where('project_id', $projectId))
            ->when($claimStatus !== '', fn ($query) => $query->whereHas('claim', fn ($claimQuery) => $claimQuery->where('status', $claimStatus)))
            ->when($fromDate !== '', fn ($query) => $query->whereDate('receipt_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($query) => $query->whereDate('receipt_date', '<=', $toDate));

        $allClaims = Claim::query()
            ->where('company_account_id', $companyAccount->id)
            ->with(['project', 'quotation.project', 'contract.project', 'contract.quotation.project', 'changeRequest.project', 'client'])
            ->get();

        $allReceipts = PaymentReceipt::query()
            ->where('company_account_id', $companyAccount->id)
            ->with(['project', 'client'])
            ->get();

        $relatedClients = Client::query()
            ->whereIn('id', $allClaims->pluck('client_id')->merge($allReceipts->pluck('client_id'))->filter()->unique()->values())
            ->orderBy('name')
            ->get(['id', 'name']);

        $relatedProjectIds = $allClaims
            ->map(fn (Claim $claim) => $this->resolveClaimProject($claim)?->id)
            ->merge($allReceipts->pluck('project_id'))
            ->filter()
            ->unique()
            ->values();

        $relatedProjects = Project::query()
            ->whereIn('id', $relatedProjectIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        $transactions = $transactionsQuery
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CompanyAccountTransaction $transaction) => [
                'id' => $transaction->id,
                'transaction_date' => $transaction->transaction_date?->toDateString(),
                'transaction_type' => $transaction->transaction_type,
                'transaction_type_label' => ErpOptions::labels('company_account_transaction_types')[$transaction->transaction_type] ?? $transaction->transaction_type,
                'direction' => $transaction->direction,
                'direction_label' => ErpOptions::labels('company_account_transaction_directions')[$transaction->direction] ?? $transaction->direction,
                'amount' => (float) $transaction->amount,
                'balance_before' => (float) $transaction->balance_before,
                'balance_after' => (float) $transaction->balance_after,
                'client_name' => $transaction->client?->name,
                'project_name' => $transaction->project?->name,
                'claim_number' => $transaction->claim?->claim_number,
                'invoice_number' => $transaction->invoice?->invoice_number,
                'receipt_number' => $transaction->receipt?->receipt_number,
                'user_name' => $transaction->creator?->name,
                'description' => $transaction->description,
            ])
            ->values();

        $claims = $claimsQuery
            ->latest('issue_date')
            ->get()
            ->map(function (Claim $claim) {
                $project = $this->resolveClaimProject($claim);

                return [
                    'id' => $claim->id,
                    'claim_number' => $claim->claim_number,
                    'title' => $claim->title,
                    'client_name' => $claim->client?->name,
                    'project_name' => $project?->name,
                    'total' => (float) $claim->total,
                    'paid_amount' => (float) $claim->paid_amount,
                    'remaining_amount' => (float) $claim->remaining_amount,
                    'status' => $claim->status,
                    'status_label' => ErpOptions::labels('claim_statuses')[$claim->status] ?? $claim->status,
                    'issue_date' => $claim->issue_date?->toDateString(),
                    'due_date' => $claim->due_date?->toDateString(),
                    'show_url' => route('claims.show', $claim),
                ];
            })
            ->values();

        $receipts = $receiptsQuery
            ->latest('receipt_date')
            ->get()
            ->map(fn (PaymentReceipt $receipt) => [
                'id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'receipt_date' => $receipt->receipt_date?->toDateString(),
                'client_name' => $receipt->client?->name,
                'project_name' => $receipt->project?->name,
                'claim_number' => $receipt->claim?->claim_number,
                'invoice_number' => $receipt->invoice?->invoice_number,
                'amount_received' => (float) $receipt->amount_received,
                'payment_method' => $receipt->payment_method,
                'payment_method_label' => ErpOptions::labels('payment_methods')[$receipt->payment_method] ?? $receipt->payment_method,
                'reference_number' => $receipt->reference_number,
                'show_url' => route('payment-receipts.show', $receipt),
            ])
            ->values();

        $summary = [
            'incoming_total' => (float) CompanyAccountTransaction::query()
                ->where('company_account_id', $companyAccount->id)
                ->where('direction', 'in')
                ->where('transaction_type', '!=', 'opening_balance')
                ->sum('amount'),
            'outgoing_total' => (float) CompanyAccountTransaction::query()
                ->where('company_account_id', $companyAccount->id)
                ->where('direction', 'out')
                ->where('transaction_type', '!=', 'opening_balance')
                ->sum('amount'),
            'transactions_count' => (int) CompanyAccountTransaction::query()->where('company_account_id', $companyAccount->id)->count(),
            'claims_count' => (int) Claim::query()->where('company_account_id', $companyAccount->id)->count(),
            'receipts_count' => (int) PaymentReceipt::query()->where('company_account_id', $companyAccount->id)->count(),
            'collected_total' => (float) CompanyAccountTransaction::query()
                ->where('company_account_id', $companyAccount->id)
                ->where('transaction_type', 'customer_collection')
                ->sum('amount'),
            'outstanding_total' => (float) Claim::query()
                ->where('company_account_id', $companyAccount->id)
                ->sum('remaining_amount'),
        ];

        return Inertia::render('CompanyAccounts/Show', [
            'account' => [
                'id' => $companyAccount->id,
                'name' => $companyAccount->name,
                'account_type' => $companyAccount->account_type,
                'account_type_label' => ErpOptions::labels('company_account_types')[$companyAccount->account_type] ?? $companyAccount->account_type,
                'account_number' => $companyAccount->account_number,
                'iban' => $companyAccount->iban,
                'beneficiary_name' => $companyAccount->beneficiary_name,
                'bank_name' => $companyAccount->bank_name,
                'currency' => $companyAccount->currency,
                'currency_label' => ErpOptions::labels('project_currencies')[$companyAccount->currency] ?? $companyAccount->currency,
                'opening_balance' => (float) $companyAccount->opening_balance,
                'current_balance' => (float) $companyAccount->current_balance,
                'status' => $companyAccount->status,
                'status_label' => ErpOptions::labels('company_account_statuses')[$companyAccount->status] ?? $companyAccount->status,
                'notes' => $companyAccount->notes,
                'edit_url' => route('company-accounts.edit', $companyAccount),
            ],
            'summary' => $summary,
            'transactions' => $transactions,
            'claims' => $claims,
            'receipts' => $receipts,
            'filters' => [
                'search' => $search,
                'client_id' => $clientId ?: '',
                'project_id' => $projectId ?: '',
                'transaction_type' => $transactionType,
                'claim_status' => $claimStatus,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
            'clients' => $relatedClients,
            'projects' => $relatedProjects,
            'transactionTypes' => ErpOptions::select('company_account_transaction_types'),
            'claimStatuses' => ErpOptions::select('claim_statuses'),
        ]);
    }

    public function edit(CompanyAccount $companyAccount): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('CompanyAccounts/Edit', [
            'account' => [
                'id' => $companyAccount->id,
                'name' => $companyAccount->name,
                'account_type' => $companyAccount->account_type,
                'account_number' => $companyAccount->account_number,
                'iban' => $companyAccount->iban,
                'beneficiary_name' => $companyAccount->beneficiary_name,
                'bank_name' => $companyAccount->bank_name,
                'currency' => $companyAccount->currency,
                'opening_balance' => (float) $companyAccount->opening_balance,
                'status' => $companyAccount->status,
                'notes' => $companyAccount->notes,
            ],
            'accountTypes' => ErpOptions::select('company_account_types'),
            'accountStatuses' => ErpOptions::select('company_account_statuses'),
            'currencies' => ErpOptions::select('project_currencies'),
        ]);
    }

    public function update(UpdateCompanyAccountRequest $request, CompanyAccount $companyAccount): RedirectResponse
    {
        $this->ensureInternalUser();

        $this->companyAccountLedgerService->updateAccount(
            $companyAccount,
            $request->validated(),
            $this->currentUser()?->id,
        );

        return to_route('company-accounts.show', $companyAccount)->with('success', 'تم تحديث حساب الشركة بنجاح.');
    }

    private function resolveClaimProject(Claim $claim): ?Project
    {
        return $claim->project
            ?: $claim->contract?->project
            ?: $claim->contract?->quotation?->project
            ?: $claim->quotation?->project
            ?: $claim->changeRequest?->project;
    }
}
