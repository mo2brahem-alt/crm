<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContractRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractPaymentSchedule;
use App\Models\Quotation;
use App\Services\ContractWorkflowService;
use App\Services\WordDocumentExporter;
use App\Support\ErpOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class ContractController extends Controller
{
    public function __construct(
        private readonly ContractWorkflowService $workflowService,
    ) {
    }

    public function index(Request $request): Response
    {
        $visibleClientId = $this->visibleClientId();
        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $clientId = $request->integer('client_id');

        $contracts = Contract::query()
            ->with(['client', 'quotation', 'project'])
            ->withCount(['paymentSchedules', 'claims', 'invoices'])
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($contractQuery) use ($search) {
                    $contractQuery
                        ->where('contract_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('quotation', fn ($quotationQuery) => $quotationQuery
                            ->where('quotation_number', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%"))
                        ->orWhereHas('project', fn ($projectQuery) => $projectQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($clientId > 0, fn ($query) => $query->where('client_id', $clientId))
            ->latest('contract_date')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Contract $contract) => [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number,
                'title' => $contract->title,
                'client_name' => $contract->client?->name,
                'quotation_number' => $contract->quotation?->quotation_number,
                'project_name' => $contract->project?->name,
                'contract_date' => $contract->contract_date?->toDateString(),
                'total_amount' => (float) $contract->total_amount,
                'currency' => $contract->currency ?: ($contract->quotation?->currency ?? 'EGP'),
                'currency_label' => ErpOptions::labels('project_currencies')[$contract->currency ?: ($contract->quotation?->currency ?? 'EGP')] ?? ($contract->currency ?: ($contract->quotation?->currency ?? 'EGP')),
                'status' => $contract->status,
                'status_label' => ErpOptions::labels('contract_statuses')[$contract->status] ?? $contract->status,
                'payment_schedules_count' => $contract->payment_schedules_count,
                'claims_count' => $contract->claims_count,
                'invoices_count' => $contract->invoices_count,
            ]);

        $statsBase = Contract::query()
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId));

        return Inertia::render('Contracts/Index', [
            'contracts' => $contracts,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'client_id' => $clientId ?: '',
            ],
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'approved' => (clone $statsBase)->where('status', 'approved')->count(),
                'active' => (clone $statsBase)->where('status', 'active')->count(),
                'withProjects' => (clone $statsBase)->whereHas('project')->count(),
            ],
            'clients' => Client::query()
                ->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId))
                ->orderBy('name')
                ->get(['id', 'name']),
            'contractStatuses' => ErpOptions::select('contract_statuses'),
        ]);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $this->ensureInternalUser();

        $quotation = $request->integer('quotation_id')
            ? Quotation::query()->with(['client', 'items', 'project'])->findOrFail($request->integer('quotation_id'))
            : null;

        if ($quotation && $quotation->contracts()->exists()) {
            return to_route('contracts.show', $quotation->contracts()->latest('contract_date')->first())
                ->with('info', 'يوجد عقد مرتبط بهذا العرض بالفعل، لذلك تم تحويلك إليه مباشرة.');
        }

        abort_if($quotation && $quotation->status !== 'accepted', 422, 'لا يمكن إنشاء عقد إلا من عرض سعر مقبول.');

        return Inertia::render('Contracts/Create', [
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'quotations' => $this->quotationOptions($quotation?->id),
            'contractStatuses' => ErpOptions::select('contract_statuses'),
            'contractPaymentTypes' => ErpOptions::select('contract_payment_types'),
            'contractPaymentScheduleStatuses' => ErpOptions::select('contract_payment_schedule_statuses'),
            'projectCurrencies' => ErpOptions::select('project_currencies'),
            'defaults' => $this->contractDefaults($quotation),
        ]);
    }

    public function store(StoreContractRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        $contract = DB::transaction(function () use ($request): Contract {
            [$payload, $schedules] = $this->contractPayload($request->validated(), (int) $request->user()?->id);

            $contract = Contract::query()->create($payload);
            $contract->paymentSchedules()->createMany($schedules);

            return $this->workflowService->sync($contract, (int) $request->user()?->id);
        });

        $this->portalNotifications()->notifyClientContractCreated(
            $contract->fresh(['client', 'quotation', 'project']),
            $this->currentUser(),
        );

        return to_route('contracts.show', $contract)->with('success', 'تم إنشاء العقد بنجاح.');
    }

    public function show(Contract $contract): Response
    {
        $this->ensureClientAccess($contract->client_id);

        $contract->load([
            'client',
            'quotation.client',
            'quotation.items',
            'paymentSchedules',
            'claims.project',
            'invoices.project',
            'project',
        ]);

        return Inertia::render('Contracts/Show', [
            'contract' => $this->transformContract($contract),
            'company' => config('erp.company'),
        ]);
    }

    public function edit(Contract $contract): Response
    {
        $this->ensureInternalUser();
        $contract->load('paymentSchedules');

        return Inertia::render('Contracts/Edit', [
            'contract' => [
                'id' => $contract->id,
                'client_id' => $contract->client_id,
                'quotation_id' => $contract->quotation_id,
                'contract_number' => $contract->contract_number,
                'title' => $contract->title,
                'description' => $contract->description,
                'contract_date' => $contract->contract_date?->toDateString(),
                'start_date' => $contract->start_date?->toDateString(),
                'expected_end_date' => $contract->expected_end_date?->toDateString(),
                'total_amount' => (float) $contract->total_amount,
                'currency' => $contract->currency ?: ($contract->quotation?->currency ?? 'EGP'),
                'status' => $contract->status,
                'notes' => $contract->notes,
                'terms' => $contract->terms,
                'payment_terms' => $contract->payment_terms,
                'payment_schedules' => $contract->paymentSchedules->map(fn (ContractPaymentSchedule $schedule) => [
                    'id' => $schedule->id,
                    'title' => $schedule->title,
                    'description' => $schedule->description,
                    'payment_type' => $schedule->payment_type,
                    'amount' => (float) $schedule->amount,
                    'percentage' => $schedule->percentage !== null ? (float) $schedule->percentage : null,
                    'due_date' => $schedule->due_date?->toDateString(),
                    'sort_order' => $schedule->sort_order,
                    'status' => $schedule->status,
                    'notes' => $schedule->notes,
                ])->values(),
            ],
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'quotations' => $this->quotationOptions($contract->quotation_id),
            'contractStatuses' => ErpOptions::select('contract_statuses'),
            'contractPaymentTypes' => ErpOptions::select('contract_payment_types'),
            'contractPaymentScheduleStatuses' => ErpOptions::select('contract_payment_schedule_statuses'),
            'projectCurrencies' => ErpOptions::select('project_currencies'),
        ]);
    }

    public function update(UpdateContractRequest $request, Contract $contract): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $contract): void {
            [$payload, $schedules] = $this->contractPayload($request->validated(), (int) $request->user()?->id, $contract);

            $contract->update($payload);
            $this->syncPaymentSchedules($contract, $schedules);
            $this->workflowService->sync($contract, (int) $request->user()?->id);
        });

        return to_route('contracts.show', $contract)->with('success', 'تم تحديث العقد بنجاح.');
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        $this->ensureInternalUser();

        if ($contract->claims()->exists() || $contract->invoices()->exists() || $contract->project()->exists()) {
            return to_route('contracts.show', $contract)->with('error', 'لا يمكن حذف العقد بعد إنشاء مطالبات أو فواتير أو مشروع مرتبط به.');
        }

        $contract->delete();

        return to_route('contracts.index')->with('success', 'تم حذف العقد بنجاح.');
    }

    public function approve(Request $request, Contract $contract): RedirectResponse
    {
        $this->ensureInternalUser();

        abort_if($contract->quotation?->status !== 'accepted', 422, 'لا يمكن اعتماد عقد مرتبط بعرض سعر غير مقبول.');

        DB::transaction(function () use ($request, $contract): void {
            $contract->update([
                'status' => 'approved',
                'approved_at' => $contract->approved_at ?: $this->historicalApprovalAt($contract),
                'updated_by' => $request->user()?->id,
            ]);

            $this->workflowService->sync($contract, (int) $request->user()?->id);
        });

        $this->portalNotifications()->notifyClientContractApproved(
            $contract->fresh(['client', 'quotation', 'project']),
            $this->currentUser(),
        );

        return to_route('contracts.show', $contract)->with('success', 'تم اعتماد العقد وإنشاء المطالبات والفواتير التلقائية.');
    }

    public function activate(Request $request, Contract $contract): RedirectResponse
    {
        $this->ensureInternalUser();

        abort_if(
            ! in_array($contract->status, ['approved', 'active', 'completed'], true),
            422,
            'لا يمكن تفعيل العقد قبل اعتماده.',
        );

        DB::transaction(function () use ($request, $contract): void {
            if (! $contract->approved_at) {
                $contract->approved_at = $this->historicalApprovalAt($contract);
            }

            $contract->status = 'active';
            $contract->activated_at ??= $this->historicalActivationAt($contract);
            $contract->updated_by = $request->user()?->id;
            $contract->save();

            $this->workflowService->sync($contract, (int) $request->user()?->id);
        });

        $this->portalNotifications()->notifyClientContractActivated(
            $contract->fresh(['client', 'quotation', 'project']),
            $this->currentUser(),
        );

        return to_route('contracts.show', $contract)->with('success', 'تم تفعيل العقد وإنشاء المشروع المرتبط به.');
    }

    public function print(Contract $contract): View
    {
        $this->ensureClientAccess($contract->client_id);
        $contract->load([
            'client',
            'quotation.client',
            'quotation.items',
            'paymentSchedules',
            'claims',
            'invoices',
            'project',
        ]);

        return view('print.contract', [
            'contract' => $this->transformContract($contract),
            'company' => config('erp.company'),
        ]);
    }

    public function exportWord(Contract $contract, WordDocumentExporter $wordExporter): HttpResponse
    {
        $this->ensureClientAccess($contract->client_id);
        $contract->load([
            'client',
            'quotation.client',
            'quotation.items',
            'paymentSchedules',
            'claims',
            'invoices',
            'project',
        ]);

        return $wordExporter->download('export.contract', [
            'contract' => $this->transformContract($contract),
            'company' => $wordExporter->companyData(config('erp.company')),
            'title' => 'عقد '.$contract->contract_number,
        ], 'contract-'.$contract->contract_number.'.doc');
    }

    private function contractPayload(array $validated, int $actorId, ?Contract $contract = null): array
    {
        $schedules = $this->normalizeSchedules(
            $validated['payment_schedules'],
            (float) $validated['total_amount'],
            $validated['contract_date'],
        );

        return [[
            'client_id' => $validated['client_id'],
            'quotation_id' => $validated['quotation_id'],
            'contract_number' => $validated['contract_number'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'contract_date' => $validated['contract_date'],
            'start_date' => $validated['start_date'] ?? null,
            'expected_end_date' => $validated['expected_end_date'] ?? null,
            'total_amount' => $validated['total_amount'],
            'currency' => $validated['currency'],
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'terms' => $validated['terms'] ?? null,
            'payment_terms' => $validated['payment_terms'] ?? null,
            'created_by' => $contract?->created_by ?: $actorId,
            'updated_by' => $actorId,
            'approved_at' => in_array($validated['status'], ['approved', 'active', 'completed'], true)
                ? ($contract?->approved_at ?: Carbon::parse($validated['contract_date'])->startOfDay())
                : $contract?->approved_at,
            'activated_at' => in_array($validated['status'], ['active', 'completed'], true)
                ? ($contract?->activated_at ?: Carbon::parse($validated['start_date'] ?? $validated['contract_date'])->startOfDay())
                : $contract?->activated_at,
        ], $schedules];
    }

    private function normalizeSchedules(array $schedules, float $contractTotal, string $contractDate): array
    {
        return collect($schedules)
            ->map(function (array $schedule, int $index) use ($contractTotal, $contractDate) {
                $amount = round((float) ($schedule['amount'] ?? 0), 2);
                $percentage = $schedule['percentage'] !== null ? round((float) $schedule['percentage'], 2) : null;

                if ($amount <= 0 && $percentage !== null && $percentage > 0) {
                    $amount = round(($contractTotal * $percentage) / 100, 2);
                }

                if ($percentage === null && $contractTotal > 0 && $amount > 0) {
                    $percentage = round(($amount / $contractTotal) * 100, 2);
                }

                return [
                    'id' => $schedule['id'] ?? null,
                    'title' => $schedule['title'],
                    'description' => $schedule['description'] ?? null,
                    'payment_type' => $schedule['payment_type'],
                    'amount' => $amount,
                    'percentage' => $percentage,
                    'due_date' => $schedule['due_date'] ?? $contractDate,
                    'sort_order' => $schedule['sort_order'] ?? ($index + 1),
                    'status' => $schedule['status'] ?? 'draft',
                    'notes' => $schedule['notes'] ?? null,
                ];
            })
            ->sortBy('sort_order')
            ->values()
            ->all();
    }

    private function syncPaymentSchedules(Contract $contract, array $schedules): void
    {
        $existingIds = $contract->paymentSchedules()->pluck('id')->all();
        $incomingIds = collect($schedules)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();

        foreach ($schedules as $schedulePayload) {
            $scheduleId = $schedulePayload['id'] ?? null;

            $payload = collect($schedulePayload)
                ->except('id')
                ->all();

            if ($scheduleId) {
                $contract->paymentSchedules()->whereKey($scheduleId)->update($payload);
                continue;
            }

            $contract->paymentSchedules()->create($payload);
        }

        $idsToRemove = array_diff($existingIds, $incomingIds);

        if ($idsToRemove === []) {
            return;
        }

        $contract->paymentSchedules()
            ->whereIn('id', $idsToRemove)
            ->get()
            ->each(function (ContractPaymentSchedule $schedule) use ($contract): void {
                if (
                    $contract->isApprovedLike()
                    || $schedule->claims()->exists()
                    || $schedule->invoices()->exists()
                ) {
                    $schedule->update(['status' => 'cancelled']);

                    return;
                }

                $schedule->delete();
            });
    }

    private function transformContract(Contract $contract): array
    {
        return [
            'id' => $contract->id,
            'contract_number' => $contract->contract_number,
            'title' => $contract->title,
            'description' => $contract->description,
            'contract_date' => $contract->contract_date?->toDateString(),
            'start_date' => $contract->start_date?->toDateString(),
            'expected_end_date' => $contract->expected_end_date?->toDateString(),
            'total_amount' => (float) $contract->total_amount,
            'currency' => $contract->currency ?: ($contract->quotation?->currency ?? 'EGP'),
            'currency_label' => ErpOptions::labels('project_currencies')[$contract->currency ?: ($contract->quotation?->currency ?? 'EGP')] ?? ($contract->currency ?: ($contract->quotation?->currency ?? 'EGP')),
            'status' => $contract->status,
            'status_label' => ErpOptions::labels('contract_statuses')[$contract->status] ?? $contract->status,
            'notes' => $contract->notes,
            'terms' => $contract->terms,
            'payment_terms' => $contract->payment_terms,
            'approved_at' => $contract->approved_at?->toDateTimeString(),
            'activated_at' => $contract->activated_at?->toDateTimeString(),
            'client' => [
                'id' => $contract->client?->id,
                'name' => $contract->client?->name,
                'company_name' => $contract->client?->company_name,
                'phone' => $contract->client?->phone,
                'email' => $contract->client?->email,
            ],
            'quotation' => $contract->quotation
                ? [
                    'id' => $contract->quotation->id,
                    'quotation_number' => $contract->quotation->quotation_number,
                    'title' => $contract->quotation->title,
                    'status' => $contract->quotation->status,
                    'status_label' => ErpOptions::labels('quotation_statuses')[$contract->quotation->status] ?? $contract->quotation->status,
                    'issue_date' => $contract->quotation->issue_date?->toDateString(),
                    'total' => (float) $contract->quotation->total,
                    'currency' => $contract->quotation->currency ?: ($contract->quotation->project?->currency ?? 'EGP'),
                    'currency_label' => ErpOptions::labels('project_currencies')[$contract->quotation->currency ?: ($contract->quotation->project?->currency ?? 'EGP')] ?? ($contract->quotation->currency ?: ($contract->quotation->project?->currency ?? 'EGP')),
                    'show_url' => route('quotations.show', $contract->quotation),
                    'items' => $contract->quotation->items->map(fn ($item) => [
                        'id' => $item->id,
                        'item_name' => $item->item_name,
                        'description' => $item->description,
                        'quantity' => (float) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'total' => (float) $item->total,
                    ])->values(),
                ]
                : null,
            'payment_schedules' => $contract->paymentSchedules->map(fn (ContractPaymentSchedule $schedule) => [
                'id' => $schedule->id,
                'title' => $schedule->title,
                'description' => $schedule->description,
                'payment_type' => $schedule->payment_type,
                'payment_type_label' => ErpOptions::labels('contract_payment_types')[$schedule->payment_type] ?? $schedule->payment_type,
                'amount' => (float) $schedule->amount,
                'percentage' => $schedule->percentage !== null ? (float) $schedule->percentage : null,
                'due_date' => $schedule->due_date?->toDateString(),
                'sort_order' => $schedule->sort_order,
                'status' => $schedule->status,
                'status_label' => ErpOptions::labels('contract_payment_schedule_statuses')[$schedule->status] ?? $schedule->status,
                'notes' => $schedule->notes,
            ])->values(),
            'claims' => $contract->claims->map(fn ($claim) => [
                'id' => $claim->id,
                'claim_number' => $claim->claim_number,
                'title' => $claim->title,
                'issue_date' => $claim->issue_date?->toDateString(),
                'due_date' => $claim->due_date?->toDateString(),
                'total' => (float) $claim->total,
                'currency' => $claim->currency ?: ($contract->currency ?: 'EGP'),
                'currency_label' => ErpOptions::labels('project_currencies')[$claim->currency ?: ($contract->currency ?: 'EGP')] ?? ($claim->currency ?: ($contract->currency ?: 'EGP')),
                'status' => $claim->status,
                'status_label' => ErpOptions::labels('claim_statuses')[$claim->status] ?? $claim->status,
                'project_name' => $claim->project?->name,
                'show_url' => route('claims.show', $claim),
            ])->values(),
            'invoices' => $contract->invoices->map(fn ($invoice) => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'title' => $invoice->title,
                'issue_date' => $invoice->issue_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'total' => (float) $invoice->total,
                'paid_amount' => (float) $invoice->paid_amount,
                'due_amount' => (float) $invoice->due_amount,
                'currency' => $invoice->currency ?: ($contract->currency ?: 'EGP'),
                'currency_label' => ErpOptions::labels('project_currencies')[$invoice->currency ?: ($contract->currency ?: 'EGP')] ?? ($invoice->currency ?: ($contract->currency ?: 'EGP')),
                'status' => $invoice->status,
                'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
                'project_name' => $invoice->project?->name,
                'show_url' => route('invoices.show', $invoice),
            ])->values(),
            'project' => $contract->project
                ? [
                    'id' => $contract->project->id,
                    'name' => $contract->project->name,
                    'status' => $contract->project->status,
                    'status_label' => ErpOptions::labels('project_statuses')[$contract->project->status] ?? $contract->project->status,
                    'show_url' => route('projects.show', $contract->project),
                ]
                : null,
            'can_approve' => in_array($contract->status, ['draft', 'pending_approval'], true) && $contract->paymentSchedules->isNotEmpty(),
            'can_activate' => in_array($contract->status, ['approved'], true),
            'approve_url' => route('contracts.approve', $contract),
            'activate_url' => route('contracts.activate', $contract),
            'print_url' => route('contracts.print', $contract),
            'export_word_url' => route('contracts.export-word', $contract),
        ];
    }

    private function quotationOptions(?int $selectedId = null): array
    {
        return Quotation::query()
            ->with(['client:id,name', 'project:id,name,type,currency'])
            ->where(function ($query) use ($selectedId) {
                $query->where('status', 'accepted');

                if ($selectedId) {
                    $query->orWhere('quotations.id', $selectedId);
                }
            })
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
                'total' => (float) $quotation->total,
                'currency' => $quotation->currency ?: ($quotation->project?->currency ?? 'EGP'),
                'currency_label' => ErpOptions::labels('project_currencies')[$quotation->currency ?: ($quotation->project?->currency ?? 'EGP')] ?? ($quotation->currency ?: ($quotation->project?->currency ?? 'EGP')),
                'description' => $quotation->description,
                'terms' => $quotation->terms,
                'payment_terms' => $quotation->payment_terms,
                'project_type' => $quotation->project?->type,
            ])
            ->values()
            ->all();
    }

    private function contractDefaults(?Quotation $quotation): array
    {
        $contractDate = $quotation?->issue_date?->toDateString() ?: now()->toDateString();

        return [
            'client_id' => $quotation?->client_id ?: '',
            'quotation_id' => $quotation?->id ?: '',
            'contract_number' => $this->nextContractNumber(),
            'title' => $quotation?->title ?: '',
            'description' => $quotation?->description,
            'contract_date' => $contractDate,
            'start_date' => null,
            'expected_end_date' => null,
            'total_amount' => $quotation ? (float) $quotation->total : 0,
            'currency' => $quotation?->currency ?: ($quotation?->project?->currency ?? 'EGP'),
            'status' => 'draft',
            'notes' => $quotation?->notes,
            'terms' => $quotation?->terms,
            'payment_terms' => $quotation?->payment_terms,
            'payment_schedules' => [
                [
                    'title' => $quotation ? 'الدفعة الكاملة لعقد '.$quotation->quotation_number : 'الدفعة الأولى',
                    'description' => $quotation?->description,
                    'payment_type' => 'advance',
                    'amount' => $quotation ? (float) $quotation->total : 0,
                    'percentage' => $quotation ? 100 : null,
                    'due_date' => $contractDate,
                    'sort_order' => 1,
                    'status' => 'draft',
                    'notes' => null,
                ],
            ],
        ];
    }

    private function historicalApprovalAt(Contract $contract): Carbon
    {
        return Carbon::parse($contract->contract_date ?: now())->startOfDay();
    }

    private function historicalActivationAt(Contract $contract): Carbon
    {
        return Carbon::parse($contract->start_date ?: $contract->contract_date ?: now())->startOfDay();
    }

    private function nextContractNumber(): string
    {
        $prefix = 'CNT-'.now()->format('Ymd');
        $sequence = Contract::query()
            ->where('contract_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }
}

