<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Services\ClientPortfolioService;
use App\Services\ProjectStudyFileService;
use App\Support\ErpOptions;
use App\Support\PublicAssetStorage;
use App\Support\ProjectMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ClientPortfolioService $portfolioService,
        private readonly ProjectStudyFileService $studyFileService,
    ) {
    }

    public function index(Request $request): Response
    {
        $visibleClientId = $this->visibleClientId();
        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $type = trim((string) $request->string('type'));
        $clientId = $request->integer('client_id');

        $projects = Project::query()
            ->with('client')
            ->withCount(['stages', 'attachments', 'changeRequests', 'studyFiles'])
            ->withAvg('stages as stage_progress', 'progress_percentage')
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($projectQuery) use ($search) {
                    $projectQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->when($clientId > 0, fn ($query) => $query->where('client_id', $clientId))
            ->orderByDesc('start_date')
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Project $project) => $this->transformProjectListItem($project));

        $statsBase = Project::query()->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId));

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'type' => $type,
                'client_id' => $clientId ?: '',
            ],
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'inProgress' => (clone $statsBase)->where('status', 'in_progress')->count(),
                'delayed' => (clone $statsBase)
                    ->whereDate('expected_delivery_date', '<', now()->toDateString())
                    ->whereNotIn('status', ['completed', 'delivered', 'closed', 'cancelled'])
                    ->count(),
                'completed' => (clone $statsBase)->whereIn('status', ['completed', 'delivered', 'closed'])->count(),
            ],
            'clients' => Client::query()
                ->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId))
                ->orderBy('name')
                ->get(['id', 'name']),
            'projectTypes' => ErpOptions::select('project_types'),
            'projectStatuses' => ErpOptions::select('project_statuses'),
            'projectCurrencies' => ErpOptions::select('project_currencies'),
        ]);
    }

    public function create(): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('Projects/Create', [
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'projectTypes' => ErpOptions::select('project_types'),
            'projectStatuses' => ErpOptions::select('project_statuses'),
            'projectCurrencies' => ErpOptions::select('project_currencies'),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        $payload = $this->projectPayload($request->validated(), $request);

        $project = Project::query()->create($payload);

        return to_route('projects.show', $project)->with('success', 'تم إنشاء المشروع بنجاح.');
    }

    public function show(Project $project): Response
    {
        $this->ensureClientAccess($project->client_id);

        $project->load([
            'client',
            'quotation',
            'contract',
            'stages',
            'attachments.uploader',
            'studyFiles.uploader',
            'payments.stage',
            'payments.claim.invoiceBySchedule',
            'payments.receipts',
            'changeRequests' => fn ($query) => $query->withCount(['quotations', 'claims', 'invoices'])->latest('request_date'),
        ]);

        return Inertia::render('Projects/Show', [
            'project' => $this->transformProjectDetails($project),
            'projectStatuses' => ErpOptions::labels('project_statuses'),
            'stageStatuses' => ErpOptions::labels('stage_statuses'),
            'attachmentCategories' => ErpOptions::labels('attachment_categories'),
            'paymentTypes' => ErpOptions::labels('payment_types'),
            'paymentStatuses' => ErpOptions::labels('payment_statuses'),
            'paymentMethods' => ErpOptions::labels('payment_methods'),
            'projectCurrencies' => ErpOptions::labels('project_currencies'),
        ]);
    }

    public function edit(Project $project): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('Projects/Edit', [
            'project' => $this->projectFormData($project),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'projectTypes' => ErpOptions::select('project_types'),
            'projectStatuses' => ErpOptions::select('project_statuses'),
            'projectCurrencies' => ErpOptions::select('project_currencies'),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $this->ensureInternalUser();

        $payload = $this->projectPayload($request->validated(), $request, $project);

        $project->update($payload);

        return to_route('projects.show', $project)->with('success', 'تم تحديث المشروع بنجاح.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->ensureInternalUser();
        $project->load(['attachments', 'changeRequests.attachments']);

        $pathsToDelete = collect([
            $project->logo,
            ...$project->attachments->pluck('file_path')->all(),
            ...$project->changeRequests->flatMap->attachments->pluck('file_path')->all(),
        ])->filter()->unique()->values();

        DB::transaction(function () use ($project): void {
            // Detach downstream documents first so MySQL does not fail while deleting the project.
            DB::table('claims')->where('project_id', $project->id)->update(['project_id' => null]);
            DB::table('invoices')->where('project_id', $project->id)->update(['project_id' => null]);
            DB::table('quotations')->where('project_id', $project->id)->update(['project_id' => null]);

            $project->delete();
        });

        $pathsToDelete->each(fn (string $path) => PublicAssetStorage::delete($path));

        return to_route('projects.index')->with('success', 'تم حذف المشروع بنجاح.');
    }

    private function projectPayload(array $validated, Request $request, ?Project $project = null): array
    {
        $financials = ProjectMetrics::financials($validated['price'], $validated['cost']);
        $slug = Str::slug($validated['name']);

        $payload = [
            ...$validated,
            ...$financials,
            'slug' => $slug !== '' ? $slug : ($project?->slug),
        ];

        if ($request->hasFile('logo')) {
            if ($project?->logo) {
                PublicAssetStorage::delete($project->logo);
            }

            $payload['logo'] = PublicAssetStorage::store($request->file('logo'), 'projects/logos');
        } elseif ($project) {
            $payload['logo'] = $project->logo;
        }

        return $payload;
    }

    private function projectFormData(Project $project): array
    {
        return [
            'id' => $project->id,
            'client_id' => $project->client_id,
            'name' => $project->name,
            'type' => $project->type,
            'currency' => $project->currency,
            'description' => $project->description,
            'price' => (float) $project->price,
            'cost' => (float) $project->cost,
            'profit' => (float) $project->profit,
            'profit_percentage' => (float) $project->profit_percentage,
            'start_date' => $project->start_date?->toDateString(),
            'expected_delivery_date' => $project->expected_delivery_date?->toDateString(),
            'actual_delivery_date' => $project->actual_delivery_date?->toDateString(),
            'status' => $project->status,
            'notes' => $project->notes,
            'logo_url' => $project->logo ? Storage::disk('public')->url($project->logo) : null,
        ];
    }

    private function transformProjectListItem(Project $project): array
    {
        $portfolio = $this->portfolioService->projectFinancialSnapshot($project);
        $payload = [
            'id' => $project->id,
            'name' => $project->name,
            'client_name' => $project->client?->name,
            'type' => $project->type,
            'type_label' => ErpOptions::labels('project_types')[$project->type] ?? $project->type,
            'currency' => $project->currency,
            'currency_label' => ErpOptions::labels('project_currencies')[$project->currency] ?? $project->currency,
            'status' => $project->status,
            'status_label' => ErpOptions::labels('project_statuses')[$project->status] ?? $project->status,
            'price' => (float) $project->price,
            'contractual_value' => (float) $portfolio['summary']['contractual_value'],
            'collected_total' => (float) $portfolio['summary']['collected_total'],
            'outstanding_total' => (float) $portfolio['summary']['outstanding_total'],
            'claims_count' => count($portfolio['claims']),
            'invoices_count' => count($portfolio['invoices']),
            'start_date' => $project->start_date?->toDateString(),
            'expected_delivery_date' => $project->expected_delivery_date?->toDateString(),
            'progress_percentage' => (int) round($project->stage_progress ?? 0),
            'stages_count' => $project->stages_count,
            'attachments_count' => $project->attachments_count,
            'change_requests_count' => $project->change_requests_count,
            'study_files_count' => $project->study_files_count,
            'logo_url' => $project->logo ? Storage::disk('public')->url($project->logo) : null,
        ];

        if (! $this->isClientPortalUser()) {
            $payload['cost'] = (float) $project->cost;
            $payload['profit'] = (float) $project->profit;
            $payload['profit_percentage'] = (float) $project->profit_percentage;
        }

        return $payload;
    }

    private function transformProjectDetails(Project $project): array
    {
        $portfolio = $this->portfolioService->projectFinancialSnapshot($project);
        $projectQuotation = $project->quotation ?: collect($portfolio['quotations'])->first();
        $projectContract = $project->contract ?: collect($portfolio['contracts'])->first();
        $approvedCrStatuses = ['approved', 'in_progress', 'completed', 'invoiced', 'closed'];
        $approvedChangeRequestsTotal = (float) $project->changeRequests
            ->whereIn('status', $approvedCrStatuses)
            ->sum('selling_price');
        $baseInvoicesTotal = (float) collect($portfolio['invoices'])->whereNull('change_request_number')->sum('total');
        $crInvoicesTotal = (float) collect($portfolio['invoices'])->whereNotNull('change_request_number')->sum('total');
        $baseClaimsTotal = (float) collect($portfolio['claims'])->whereNull('change_request_number')->sum('total');
        $crClaimsTotal = (float) collect($portfolio['claims'])->whereNotNull('change_request_number')->sum('total');
        $isClientPortal = $this->isClientPortalUser();

        $payload = [
            'id' => $project->id,
            'view_mode' => $isClientPortal ? 'client' : 'internal',
            'name' => $project->name,
            'slug' => $project->slug,
            'description' => $project->description,
            'type' => $project->type,
            'type_label' => ErpOptions::labels('project_types')[$project->type] ?? $project->type,
            'currency' => $project->currency,
            'currency_label' => ErpOptions::labels('project_currencies')[$project->currency] ?? $project->currency,
            'status' => $project->status,
            'status_label' => ErpOptions::labels('project_statuses')[$project->status] ?? $project->status,
            'is_closed_like' => in_array($project->status, ['completed', 'delivered', 'closed'], true),
            'price' => (float) $project->price,
            'start_date' => $project->start_date?->toDateString(),
            'expected_delivery_date' => $project->expected_delivery_date?->toDateString(),
            'actual_delivery_date' => $project->actual_delivery_date?->toDateString(),
            'notes' => $isClientPortal ? null : $project->notes,
            'logo_url' => $project->logo ? Storage::disk('public')->url($project->logo) : null,
            'progress_percentage' => $project->stageProgress(),
            'payment_summary' => $project->paymentSummary(),
            'financial_summary' => [
                'base_project_value' => (float) $project->price,
                'approved_change_requests_total' => $approvedChangeRequestsTotal,
                'grand_total' => (float) $project->price + $approvedChangeRequestsTotal,
                'contractual_value' => (float) $portfolio['summary']['contractual_value'],
                'accepted_quotations_total' => (float) $portfolio['summary']['accepted_quotations_total'],
                'base_invoices_total' => $baseInvoicesTotal,
                'change_request_invoices_total' => $crInvoicesTotal,
                'base_claims_total' => $baseClaimsTotal,
                'change_request_claims_total' => $crClaimsTotal,
                'claims_total' => (float) $portfolio['summary']['claims_total'],
                'invoices_total' => (float) $portfolio['summary']['invoices_total'],
                'collected_total' => (float) $portfolio['summary']['collected_total'],
                'outstanding_total' => (float) $portfolio['summary']['outstanding_total'],
            ],
            'client' => [
                'id' => $project->client?->id,
                'name' => $project->client?->name,
                'company_name' => $project->client?->company_name,
                'phone' => $project->client?->phone,
                'email' => $project->client?->email,
                'contact_person' => $project->client?->contact_person,
            ],
            'quotation' => $projectQuotation
                ? [
                    'id' => is_array($projectQuotation) ? $projectQuotation['id'] : $projectQuotation->id,
                    'quotation_number' => is_array($projectQuotation) ? $projectQuotation['quotation_number'] : $projectQuotation->quotation_number,
                    'title' => is_array($projectQuotation) ? $projectQuotation['title'] : $projectQuotation->title,
                    'show_url' => is_array($projectQuotation) ? $projectQuotation['show_url'] : route('quotations.show', $projectQuotation),
                ]
                : null,
            'contract' => $projectContract
                ? [
                    'id' => is_array($projectContract) ? $projectContract['id'] : $projectContract->id,
                    'contract_number' => is_array($projectContract) ? $projectContract['contract_number'] : $projectContract->contract_number,
                    'title' => is_array($projectContract) ? $projectContract['title'] : $projectContract->title,
                    'status' => is_array($projectContract) ? $projectContract['status'] : $projectContract->status,
                    'status_label' => is_array($projectContract)
                        ? $projectContract['status_label']
                        : (ErpOptions::labels('contract_statuses')[$projectContract->status] ?? $projectContract->status),
                    'show_url' => is_array($projectContract) ? $projectContract['show_url'] : route('contracts.show', $projectContract),
                ]
                : null,
            'stages' => $project->stages->map(fn ($stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
                'description' => $stage->description,
                'status' => $stage->status,
                'status_label' => ErpOptions::labels('stage_statuses')[$stage->status] ?? $stage->status,
                'progress_percentage' => $stage->progress_percentage,
                'sort_order' => $stage->sort_order,
                'start_date' => $stage->start_date?->toDateString(),
                'expected_end_date' => $stage->expected_end_date?->toDateString(),
                'actual_completion_date' => $stage->actual_completion_date?->toDateString(),
                'notes' => $isClientPortal ? null : $stage->notes,
            ])->values(),
            'attachments' => $isClientPortal
                ? []
                : $project->attachments->map(fn ($attachment) => [
                    'id' => $attachment->id,
                    'title' => $attachment->title,
                    'file_name' => $attachment->file_name,
                    'file_type' => $attachment->file_type,
                    'file_size' => $attachment->file_size,
                    'category' => $attachment->category,
                    'category_label' => ErpOptions::labels('attachment_categories')[$attachment->category] ?? $attachment->category,
                    'notes' => $attachment->notes,
                    'url' => $attachment->fileUrl(),
                    'is_image' => $attachment->isImage(),
                    'uploaded_by' => $attachment->uploader?->name,
                    'created_at' => $attachment->created_at?->toDateString(),
                ])->values(),
            'legacy_attachments_hidden' => $isClientPortal && $project->attachments->isNotEmpty(),
            'study_files' => $this->studyFilesForProject($project),
            'change_requests_summary' => [
                'count' => $project->changeRequests->count(),
                'approved_value_total' => $approvedChangeRequestsTotal,
                'create_url' => route('change-requests.create', ['project_id' => $project->id]),
            ],
            'change_requests' => $project->changeRequests->map(fn ($changeRequest) => [
                'id' => $changeRequest->id,
                'cr_number' => $changeRequest->cr_number,
                'title' => $changeRequest->title,
                'status' => $changeRequest->status,
                'status_label' => ErpOptions::labels('change_request_statuses')[$changeRequest->status] ?? $changeRequest->status,
                'progress_percentage' => (int) $changeRequest->progress_percentage,
                'execution_context' => $changeRequest->execution_context,
                'execution_context_label' => ErpOptions::labels('change_request_execution_contexts')[$changeRequest->execution_context] ?? $changeRequest->execution_context,
                'project_status_at_creation' => $changeRequest->project_status_at_creation,
                'project_status_at_creation_label' => ErpOptions::labels('project_statuses')[$changeRequest->project_status_at_creation] ?? $changeRequest->project_status_at_creation,
                'request_date' => $changeRequest->request_date?->toDateString(),
                'selling_price' => (float) $changeRequest->selling_price,
                'quotations_count' => $changeRequest->quotations_count,
                'claims_count' => $changeRequest->claims_count,
                'invoices_count' => $changeRequest->invoices_count,
                'show_url' => route('change-requests.show', $changeRequest),
            ])->values(),
            'payments' => $project->payments->map(fn (ProjectPayment $payment) => [
                'id' => $payment->id,
                'title' => $payment->title,
                'payment_type' => $payment->payment_type,
                'payment_type_label' => ErpOptions::labels('payment_types')[$payment->payment_type] ?? $payment->payment_type,
                'amount' => (float) $payment->amount,
                'percentage' => $payment->percentage !== null ? (float) $payment->percentage : null,
                'due_date' => $payment->due_date?->toDateString(),
                'paid_date' => $payment->paid_date?->toDateString(),
                'paid_amount' => (float) $payment->paid_amount,
                'remaining_amount' => (float) $payment->remaining_amount,
                'status' => $payment->status,
                'status_label' => ErpOptions::labels('payment_statuses')[$payment->status] ?? $payment->status,
                'notes' => $isClientPortal ? null : $payment->notes,
                'stage_name' => $payment->stage?->name,
                'claim' => $payment->claim
                    ? [
                        'id' => $payment->claim->id,
                        'claim_number' => $payment->claim->claim_number,
                        'title' => $payment->claim->title,
                        'status' => $payment->claim->status,
                        'status_label' => ErpOptions::labels('claim_statuses')[$payment->claim->status] ?? $payment->claim->status,
                        'invoice_number' => $payment->claim->invoiceBySchedule?->invoice_number,
                        'show_url' => route('claims.show', $payment->claim),
                    ]
                    : null,
                'receipts' => $payment->receipts->map(fn ($receipt) => [
                    'id' => $receipt->id,
                    'receipt_number' => $receipt->receipt_number,
                    'receipt_date' => $receipt->receipt_date?->toDateString(),
                    'amount_received' => (float) $receipt->amount_received,
                    'payment_method' => $receipt->payment_method,
                    'payment_method_label' => ErpOptions::labels('payment_methods')[$receipt->payment_method] ?? $receipt->payment_method,
                    'received_by' => $receipt->received_by,
                    'print_url' => route('payment-receipts.print', $receipt),
                ])->values(),
            ])->values(),
            'quotations' => $portfolio['quotations'],
            'contracts' => $portfolio['contracts'],
            'claims' => $portfolio['claims'],
            'invoices' => $portfolio['invoices'],
        ];

        if (! $isClientPortal) {
            $payload['cost'] = (float) $project->cost;
            $payload['profit'] = (float) $project->profit;
            $payload['profit_percentage'] = (float) $project->profit_percentage;
            $payload['change_requests_summary']['cost_total'] = (float) $project->changeRequests->sum('cost');
            $payload['change_requests_summary']['profit_total'] = (float) $project->changeRequests->sum('profit');
            $payload['change_requests'] = collect($payload['change_requests'])
                ->values()
                ->map(function (array $changeRequest, int $index) use ($project) {
                    $source = $project->changeRequests->values()->get($index);

                    return [
                        ...$changeRequest,
                        'cost' => (float) $source->cost,
                        'profit' => (float) $source->profit,
                        'profit_percentage' => (float) $source->profit_percentage,
                    ];
                })
                ->values()
                ->all();
        } else {
            $payload['change_requests'] = collect($payload['change_requests'])->values()->all();
        }

        return $payload;
    }

    private function studyFilesForProject(Project $project): array
    {
        $files = $project->studyFiles;

        if ($this->isClientPortalUser()) {
            $files = $files->where('is_client_viewable', true)->values();
        }

        return $files->map(fn ($studyFile) => [
            'id' => $studyFile->id,
            'title' => $studyFile->title,
            'description' => $studyFile->description,
            'original_file_name' => $studyFile->original_file_name,
            'mime_type' => $studyFile->mime_type,
            'file_size' => $studyFile->file_size,
            'preview_type' => $studyFile->previewType(),
            'supports_preview' => $studyFile->supportsPreview(),
            'visibility_type' => $studyFile->visibility_type,
            'visibility_label' => ErpOptions::labels('project_study_file_visibility_types')[$studyFile->visibility_type] ?? $studyFile->visibility_type,
            'is_client_viewable' => (bool) $studyFile->is_client_viewable,
            'sort_order' => $studyFile->sort_order,
            'uploaded_by' => $studyFile->uploader?->name,
            'created_at' => $studyFile->created_at?->toDateString(),
            'viewer_url' => $this->studyFileService->temporaryViewerUrl($studyFile),
        ])->values()->all();
    }
}
