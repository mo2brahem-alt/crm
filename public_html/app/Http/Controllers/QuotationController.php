<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use App\Models\ChangeRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\Quotation;
use App\Services\WordDocumentExporter;
use App\Support\DocumentTotals;
use App\Support\ErpOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function index(Request $request): Response
    {
        $visibleClientId = $this->visibleClientId();
        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $clientId = $request->integer('client_id');

        $quotations = Quotation::query()
            ->with([
                'client',
                'project',
                'changeRequest',
                'contracts:id,quotation_id,contract_number,status,contract_date',
            ])
            ->withCount('contracts')
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($quotationQuery) use ($search) {
                    $quotationQuery
                        ->where('quotation_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('project', fn ($projectQuery) => $projectQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('changeRequest', fn ($changeRequestQuery) => $changeRequestQuery->where('cr_number', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($clientId > 0, fn ($query) => $query->where('client_id', $clientId))
            ->latest('issue_date')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Quotation $quotation) => [
                'id' => $quotation->id,
                'quotation_number' => $quotation->quotation_number,
                'title' => $quotation->title,
                'client_name' => $quotation->client?->name,
                'project_name' => $quotation->project?->name,
                'change_request_number' => $quotation->changeRequest?->cr_number,
                'issue_date' => $quotation->issue_date?->toDateString(),
                'valid_until' => $quotation->valid_until?->toDateString(),
                'total' => (float) $quotation->total,
                'currency' => $quotation->currency ?: ($quotation->project?->currency ?? 'EGP'),
                'currency_label' => ErpOptions::labels('project_currencies')[$quotation->currency ?: ($quotation->project?->currency ?? 'EGP')] ?? ($quotation->currency ?: ($quotation->project?->currency ?? 'EGP')),
                'status' => $quotation->status,
                'status_label' => ErpOptions::labels('quotation_statuses')[$quotation->status] ?? $quotation->status,
                'contracts_count' => $quotation->contracts_count,
                'has_contracts' => $quotation->contracts_count > 0,
                'primary_contract' => $quotation->contracts->first()
                    ? [
                        'id' => $quotation->contracts->first()->id,
                        'contract_number' => $quotation->contracts->first()->contract_number,
                        'status' => $quotation->contracts->first()->status,
                        'status_label' => ErpOptions::labels('contract_statuses')[$quotation->contracts->first()->status] ?? $quotation->contracts->first()->status,
                        'show_url' => route('contracts.show', $quotation->contracts->first()),
                    ]
                    : null,
                'source_type' => $quotation->change_request_id ? 'change_request' : 'project',
            ]);

        $statsBase = Quotation::query()
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId));

        return Inertia::render('Quotations/Index', [
            'quotations' => $quotations,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'client_id' => $clientId ?: '',
            ],
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'accepted' => (clone $statsBase)->where('status', 'accepted')->count(),
                'expired' => (clone $statsBase)->where('status', 'expired')->count(),
                'changeRequests' => (clone $statsBase)->whereNotNull('change_request_id')->count(),
            ],
            'clients' => Client::query()->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId))->orderBy('name')->get(['id', 'name']),
            'quotationStatuses' => ErpOptions::select('quotation_statuses'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->ensureInternalUser();

        $changeRequest = $request->integer('change_request_id')
            ? ChangeRequest::query()->with('project:id,currency')->find($request->integer('change_request_id'))
            : null;
        $projectId = $request->integer('project_id') ?: $changeRequest?->project_id;

        return Inertia::render('Quotations/Create', [
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'projects' => $this->projectOptions(),
            'changeRequests' => $this->changeRequestOptions(),
            'quotationStatuses' => ErpOptions::select('quotation_statuses'),
            'projectCurrencies' => ErpOptions::select('project_currencies'),
            'defaults' => [
                'client_id' => $request->integer('client_id') ?: '',
                'project_id' => $projectId ?: '',
                'change_request_id' => $changeRequest?->id ?: '',
                'parent_quotation_id' => $request->integer('parent_quotation_id') ?: '',
                'quotation_number' => $this->nextQuotationNumber(),
                'title' => '',
                'description' => '',
                'issue_date' => now()->toDateString(),
                'currency' => $this->defaultQuotationCurrency($projectId ?: null, $changeRequest?->project?->currency),
                'status' => 'draft',
            ],
        ]);
    }

    public function store(StoreQuotationRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        $quotation = DB::transaction(function () use ($request): Quotation {
            [$payload, $items] = $this->quotationPayload($request->validated());

            $quotation = Quotation::query()->create($payload);
            $quotation->items()->createMany($items);

            return $quotation;
        });

        $this->portalNotifications()->notifyClientQuotationPublished(
            $quotation->fresh(['client', 'project']),
            $this->currentUser(),
        );

        return to_route('quotations.show', $quotation)->with('success', 'تم إنشاء عرض السعر بنجاح.');
    }

    public function show(Quotation $quotation): Response
    {
        $this->ensureClientAccess($quotation->client_id);
        $quotation->load(['client', 'project', 'changeRequest', 'parentQuotation', 'items', 'contracts.project']);

        return Inertia::render('Quotations/Show', [
            'quotation' => $this->transformQuotation($quotation),
            'company' => config('erp.company'),
        ]);
    }

    public function edit(Quotation $quotation): Response
    {
        $this->ensureInternalUser();
        $quotation->load('items');

        return Inertia::render('Quotations/Edit', [
            'quotation' => [
                'id' => $quotation->id,
                'client_id' => $quotation->client_id,
                'project_id' => $quotation->project_id,
                'change_request_id' => $quotation->change_request_id,
                'parent_quotation_id' => $quotation->parent_quotation_id,
                'quotation_number' => $quotation->quotation_number,
                'title' => $quotation->title,
                'description' => $quotation->description,
                'issue_date' => $quotation->issue_date?->toDateString(),
                'valid_until' => $quotation->valid_until?->toDateString(),
                'currency' => $quotation->currency ?: ($quotation->project?->currency ?? 'EGP'),
                'discount' => (float) $quotation->discount,
                'tax' => (float) $quotation->tax,
                'status' => $quotation->status,
                'notes' => $quotation->notes,
                'terms' => $quotation->terms,
                'execution_period' => $quotation->execution_period,
                'payment_terms' => $quotation->payment_terms,
                'items' => $quotation->items->map(fn ($item) => [
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ])->values(),
            ],
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'projects' => $this->projectOptions(),
            'changeRequests' => $this->changeRequestOptions(),
            'quotationStatuses' => ErpOptions::select('quotation_statuses'),
            'projectCurrencies' => ErpOptions::select('project_currencies'),
        ]);
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $quotation): void {
            [$payload, $items] = $this->quotationPayload($request->validated(), $quotation);

            $quotation->update($payload);
            $quotation->items()->delete();
            $quotation->items()->createMany($items);
        });

        return to_route('quotations.show', $quotation)->with('success', 'تم تحديث عرض السعر بنجاح.');
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        $this->ensureInternalUser();
        $quotation->delete();

        return to_route('quotations.index')->with('success', 'تم حذف عرض السعر بنجاح.');
    }

    public function print(Quotation $quotation): View
    {
        $this->ensureClientAccess($quotation->client_id);
        $quotation->load(['client', 'project', 'changeRequest', 'parentQuotation', 'items', 'contracts.project']);

        return view('print.quotation', [
            'quotation' => $this->transformQuotation($quotation),
            'company' => config('erp.company'),
        ]);
    }

    public function exportWord(Quotation $quotation, WordDocumentExporter $wordExporter): HttpResponse
    {
        $this->ensureClientAccess($quotation->client_id);
        $quotation->load(['client', 'project', 'changeRequest', 'parentQuotation', 'items', 'contracts.project']);

        return $wordExporter->download('export.quotation', [
            'quotation' => $this->transformQuotation($quotation),
            'company' => $wordExporter->companyData(config('erp.company')),
            'title' => 'عرض سعر '.$quotation->quotation_number,
        ], 'quotation-'.$quotation->quotation_number.'.doc');
    }

    private function quotationPayload(array $validated, ?Quotation $quotation = null): array
    {
        $items = DocumentTotals::normalizeItems($validated['items']);
        $totals = DocumentTotals::totals(
            $items,
            (float) ($validated['discount'] ?? 0),
            (float) ($validated['tax'] ?? 0),
        );
        $changeRequestId = $validated['change_request_id'] ?? null;

        return [[
            'client_id' => $validated['client_id'],
            'project_id' => $validated['project_id'] ?? null,
            'change_request_id' => $changeRequestId,
            'parent_quotation_id' => $validated['parent_quotation_id'] ?? $this->resolveParentQuotationId($validated['project_id'] ?? null, $changeRequestId, $quotation?->id),
            'quotation_number' => $validated['quotation_number'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'issue_date' => $validated['issue_date'],
            'valid_until' => $validated['valid_until'] ?? null,
            'currency' => $validated['currency'],
            'status' => DocumentTotals::quotationStatus(
                $validated['valid_until'] ?? null,
                $validated['status'],
            ),
            'notes' => $validated['notes'] ?? null,
            'terms' => $validated['terms'] ?? null,
            'execution_period' => $validated['execution_period'] ?? null,
            'payment_terms' => $validated['payment_terms'] ?? null,
            'created_by' => $quotation?->created_by ?: $this->currentUser()?->id,
            'updated_by' => $this->currentUser()?->id,
            ...$totals,
        ], $items];
    }

    private function transformQuotation(Quotation $quotation): array
    {
        return [
            'id' => $quotation->id,
            'quotation_number' => $quotation->quotation_number,
            'title' => $quotation->title,
            'description' => $quotation->description,
            'issue_date' => $quotation->issue_date?->toDateString(),
            'valid_until' => $quotation->valid_until?->toDateString(),
            'subtotal' => (float) $quotation->subtotal,
            'discount' => (float) $quotation->discount,
            'tax' => (float) $quotation->tax,
            'total' => (float) $quotation->total,
            'currency' => $quotation->currency ?: ($quotation->project?->currency ?? 'EGP'),
            'currency_label' => ErpOptions::labels('project_currencies')[$quotation->currency ?: ($quotation->project?->currency ?? 'EGP')] ?? ($quotation->currency ?: ($quotation->project?->currency ?? 'EGP')),
            'status' => $quotation->status,
            'status_label' => ErpOptions::labels('quotation_statuses')[$quotation->status] ?? $quotation->status,
            'notes' => $quotation->notes,
            'terms' => $quotation->terms,
            'execution_period' => $quotation->execution_period,
            'payment_terms' => $quotation->payment_terms,
            'client' => [
                'id' => $quotation->client?->id,
                'name' => $quotation->client?->name,
                'company_name' => $quotation->client?->company_name,
                'phone' => $quotation->client?->phone,
                'email' => $quotation->client?->email,
            ],
            'project' => [
                'id' => $quotation->project?->id,
                'name' => $quotation->project?->name,
            ],
            'change_request' => $quotation->changeRequest
                ? [
                    'id' => $quotation->changeRequest->id,
                    'cr_number' => $quotation->changeRequest->cr_number,
                    'title' => $quotation->changeRequest->title,
                    'show_url' => route('change-requests.show', $quotation->changeRequest),
                ]
                : null,
            'parent_quotation' => $quotation->parentQuotation
                ? [
                    'id' => $quotation->parentQuotation->id,
                    'quotation_number' => $quotation->parentQuotation->quotation_number,
                    'show_url' => route('quotations.show', $quotation->parentQuotation),
                ]
                : null,
            'items' => $quotation->items->map(fn ($item) => [
                'id' => $item->id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total' => (float) $item->total,
            ])->values(),
            'contracts' => $quotation->contracts->map(fn ($contract) => [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number,
                'title' => $contract->title,
                'status' => $contract->status,
                'status_label' => ErpOptions::labels('contract_statuses')[$contract->status] ?? $contract->status,
                'project_name' => $contract->project?->name,
                'show_url' => route('contracts.show', $contract),
            ])->values(),
            'primary_contract' => $quotation->contracts->first()
                ? [
                    'id' => $quotation->contracts->first()->id,
                    'contract_number' => $quotation->contracts->first()->contract_number,
                    'title' => $quotation->contracts->first()->title,
                    'status' => $quotation->contracts->first()->status,
                    'status_label' => ErpOptions::labels('contract_statuses')[$quotation->contracts->first()->status] ?? $quotation->contracts->first()->status,
                    'show_url' => route('contracts.show', $quotation->contracts->first()),
                ]
                : null,
            'can_create_contract' => $quotation->status === 'accepted' && $quotation->contracts->isEmpty(),
            'create_contract_url' => route('contracts.create', ['quotation_id' => $quotation->id]),
            'source_type' => $quotation->change_request_id ? 'change_request' : 'project',
            'print_url' => route('quotations.print', $quotation),
            'export_word_url' => route('quotations.export-word', $quotation),
        ];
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

    private function resolveParentQuotationId(?int $projectId, ?int $changeRequestId, ?int $ignoreId = null): ?int
    {
        if (! $projectId || ! $changeRequestId) {
            return null;
        }

        return Quotation::query()
            ->where('project_id', $projectId)
            ->whereNull('change_request_id')
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->latest('issue_date')
            ->value('id');
    }

    private function nextQuotationNumber(): string
    {
        $prefix = 'QUO-'.now()->format('Ymd');
        $sequence = Quotation::query()
            ->where('quotation_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }

    private function defaultQuotationCurrency(?int $projectId = null, ?string $fallback = null): string
    {
        if ($projectId) {
            return Project::query()->whereKey($projectId)->value('currency') ?: ($fallback ?: 'EGP');
        }

        return $fallback ?: 'EGP';
    }
}
