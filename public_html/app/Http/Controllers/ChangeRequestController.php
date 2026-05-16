<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChangeRequestRequest;
use App\Http\Requests\UpdateChangeRequestRequest;
use App\Models\ChangeRequest;
use App\Models\Client;
use App\Models\Project;
use App\Support\ErpOptions;
use App\Support\FinancialMetrics;
use App\Support\PublicAssetStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ChangeRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $visibleClientId = $this->visibleClientId();
        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));
        $executionContext = trim((string) $request->string('execution_context'));
        $clientId = $request->integer('client_id');

        $changeRequests = ChangeRequest::query()
            ->with(['project.client'])
            ->when($visibleClientId, fn ($query) => $query->whereHas('project', fn ($projectQuery) => $projectQuery->where('client_id', $visibleClientId)))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($changeRequestQuery) use ($search) {
                    $changeRequestQuery
                        ->where('cr_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('project', fn ($projectQuery) => $projectQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('project.client', fn ($clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($executionContext !== '', fn ($query) => $query->where('execution_context', $executionContext))
            ->when($clientId > 0, fn ($query) => $query->whereHas('project', fn ($projectQuery) => $projectQuery->where('client_id', $clientId)))
            ->latest('request_date')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (ChangeRequest $changeRequest) => $this->transformIndexItem($changeRequest));

        $statsBase = ChangeRequest::query()
            ->when($visibleClientId, fn ($query) => $query->whereHas('project', fn ($projectQuery) => $projectQuery->where('client_id', $visibleClientId)));

        return Inertia::render('ChangeRequests/Index', [
            'changeRequests' => $changeRequests,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'execution_context' => $executionContext,
                'client_id' => $clientId ?: '',
            ],
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'approved' => (clone $statsBase)->whereIn('status', $this->approvedStatuses())->count(),
                'afterDelivery' => (clone $statsBase)->where('execution_context', 'after_delivery')->count(),
                'afterClosure' => (clone $statsBase)->where('execution_context', 'after_closure')->count(),
            ],
            'clients' => Client::query()
                ->when($visibleClientId, fn ($query) => $query->whereKey($visibleClientId))
                ->orderBy('name')
                ->get(['id', 'name']),
            'changeRequestStatuses' => ErpOptions::select('change_request_statuses'),
            'executionContexts' => ErpOptions::select('change_request_execution_contexts'),
        ]);
    }

    public function create(Request $request): Response
    {
        $projectId = $request->integer('project_id');
        $selectedProject = $projectId > 0
            ? Project::query()->with('client:id,name')->find($projectId)
            : null;
        $isClientPortal = $this->isClientPortalUser();

        if ($isClientPortal) {
            abort_unless($selectedProject, 404);
            $this->ensureClientAccess($selectedProject->client_id);
        } else {
            $this->ensureInternalUser();
        }

        return Inertia::render('ChangeRequests/Create', [
            'projects' => $this->projectOptions($this->visibleClientId()),
            'requestTypes' => ErpOptions::select('change_request_request_types'),
            'requestedByOptions' => ErpOptions::select('change_request_requested_by'),
            'executionContexts' => ErpOptions::select('change_request_execution_contexts'),
            'changeRequestStatuses' => ErpOptions::select('change_request_statuses'),
            'attachmentCategories' => ErpOptions::select('change_request_attachment_categories'),
            'formMode' => $isClientPortal ? 'client' : 'internal',
            'selectedProject' => $selectedProject
                ? [
                    'id' => $selectedProject->id,
                    'name' => $selectedProject->name,
                    'client_name' => $selectedProject->client?->name,
                    'status' => $selectedProject->status,
                    'status_label' => ErpOptions::labels('project_statuses')[$selectedProject->status] ?? $selectedProject->status,
                    'is_closed_like' => $this->isClosedLikeProjectStatus($selectedProject->status),
                ]
                : null,
            'backUrl' => $selectedProject ? route('projects.show', $selectedProject) : route('change-requests.index'),
            'defaults' => [
                'project_id' => $selectedProject?->id ?: '',
                'cr_number' => $this->nextChangeRequestNumber(),
                'request_date' => now()->toDateString(),
                'request_type' => 'modification',
                'requested_by' => 'client',
                'execution_context' => $this->defaultExecutionContext($selectedProject?->status),
                'status' => 'new',
                'progress_percentage' => 0,
            ],
        ]);
    }

    public function store(StoreChangeRequestRequest $request): RedirectResponse
    {
        $isClientPortal = $this->isClientPortalUser();

        if (! $isClientPortal) {
            $this->ensureInternalUser();
        }

        $changeRequest = DB::transaction(function () use ($request, $isClientPortal): ChangeRequest {
            $project = Project::query()->findOrFail($request->integer('project_id'));

            if ($isClientPortal) {
                $this->ensureClientAccess($project->client_id);
            }

            $payload = $this->changeRequestPayload($request->validated(), $project, null, $isClientPortal);
            $changeRequest = ChangeRequest::query()->create($payload);

            $this->storeAttachments($changeRequest, $request->file('attachments', []));
            $this->reopenProjectIfRequested($project, $request->boolean('reopen_project'));

            return $changeRequest;
        });

        if ($isClientPortal && $this->currentUser()) {
            $this->portalNotifications()->notifyInternalChangeRequestSubmitted($changeRequest, $this->currentUser());
        }

        return to_route('change-requests.show', $changeRequest)->with(
            'success',
            $isClientPortal ? 'تم إرسال المهمة بنجاح وتحويلها إلى طلب تعديل، وسيصلك إشعار عند مراجعته أو تحديث نسبة إنجازه.' : 'تم إنشاء طلب التغيير بنجاح.',
        );
    }

    public function show(ChangeRequest $changeRequest): Response
    {
        $changeRequest->load([
            'project.client',
            'attachments.uploader',
            'messages.sender',
            'messages.attachments.uploader',
            'creator',
            'updater',
            'quotations.parentQuotation',
            'claims.parentClaim',
            'invoices.parentInvoice',
        ]);

        $this->ensureClientAccess($changeRequest->project->client_id);

        $project = $changeRequest->project;
        $project->loadMissing(['changeRequests', 'quotations', 'claims', 'invoices']);

        return Inertia::render('ChangeRequests/Show', [
            'changeRequest' => $this->transformDetails($changeRequest, $project),
            'company' => config('erp.company'),
        ]);
    }

    public function edit(ChangeRequest $changeRequest): Response
    {
        $this->ensureInternalUser();
        $changeRequest->load(['project.client', 'attachments.uploader']);

        return Inertia::render('ChangeRequests/Edit', [
            'changeRequest' => $this->transformFormData($changeRequest),
            'projects' => $this->projectOptions(),
            'requestTypes' => ErpOptions::select('change_request_request_types'),
            'requestedByOptions' => ErpOptions::select('change_request_requested_by'),
            'executionContexts' => ErpOptions::select('change_request_execution_contexts'),
            'changeRequestStatuses' => ErpOptions::select('change_request_statuses'),
            'attachmentCategories' => ErpOptions::select('change_request_attachment_categories'),
        ]);
    }

    public function update(UpdateChangeRequestRequest $request, ChangeRequest $changeRequest): RedirectResponse
    {
        $this->ensureInternalUser();
        $previousStatus = $changeRequest->status;
        $previousProgress = (int) $changeRequest->progress_percentage;

        DB::transaction(function () use ($request, $changeRequest): void {
            $project = $changeRequest->project()->firstOrFail();
            $changeRequest->update($this->changeRequestPayload($request->validated(), $project, $changeRequest));

            $this->storeAttachments($changeRequest, $request->file('attachments', []));
            $this->reopenProjectIfRequested($project, $request->boolean('reopen_project'));
        });

        $changeRequest->refresh();

        if ($this->currentUser()) {
            $this->portalNotifications()->notifyClientChangeRequestUpdated(
                $changeRequest,
                $this->currentUser(),
                $previousStatus,
                $previousProgress,
            );
        }

        return to_route('change-requests.show', $changeRequest)->with('success', 'تم تحديث طلب التغيير بنجاح.');
    }

    public function approve(ChangeRequest $changeRequest): RedirectResponse
    {
        $this->ensureInternalUser();

        if ($changeRequest->isRejected()) {
            return to_route('change-requests.show', $changeRequest)->with('error', 'لا يمكن اعتماد طلب تم رفضه أو إلغاؤه.');
        }

        $this->applyWorkflowStatusUpdate(
            $changeRequest,
            'approved',
            (int) $changeRequest->progress_percentage,
        );

        return to_route('change-requests.show', $changeRequest)->with('success', 'تم اعتماد طلب التعديل بنجاح.');
    }

    public function startWork(ChangeRequest $changeRequest): RedirectResponse
    {
        $this->ensureInternalUser();

        if ($changeRequest->isRejected()) {
            return to_route('change-requests.show', $changeRequest)->with('error', 'لا يمكن بدء التنفيذ على طلب مرفوض أو ملغي.');
        }

        $this->applyWorkflowStatusUpdate(
            $changeRequest,
            'in_progress',
            (int) $changeRequest->progress_percentage,
        );

        return to_route('change-requests.show', $changeRequest)->with('success', 'تم تحويل الطلب إلى جارٍ التنفيذ.');
    }

    public function complete(ChangeRequest $changeRequest): RedirectResponse
    {
        $this->ensureInternalUser();

        if ($changeRequest->isRejected()) {
            return to_route('change-requests.show', $changeRequest)->with('error', 'لا يمكن إكمال طلب مرفوض أو ملغي.');
        }

        $this->applyWorkflowStatusUpdate(
            $changeRequest,
            'completed',
            100,
        );

        return to_route('change-requests.show', $changeRequest)->with('success', 'تم وضع الطلب في حالة مكتمل.');
    }

    public function destroy(ChangeRequest $changeRequest): RedirectResponse
    {
        $this->ensureInternalUser();
        $changeRequest->load(['attachments', 'quotations', 'claims', 'invoices']);

        if ($changeRequest->quotations->isNotEmpty() || $changeRequest->claims->isNotEmpty() || $changeRequest->invoices->isNotEmpty()) {
            return to_route('change-requests.show', $changeRequest)->with('error', 'لا يمكن حذف طلب التغيير لوجود مستندات مالية أو تجارية مرتبطة به.');
        }

        $changeRequest->attachments->each(fn ($attachment) => PublicAssetStorage::delete($attachment->file_path));
        $changeRequest->delete();

        return to_route('change-requests.index')->with('success', 'تم حذف طلب التغيير بنجاح.');
    }

    private function changeRequestPayload(
        array $validated,
        Project $project,
        ?ChangeRequest $changeRequest = null,
        bool $forcePortalDefaults = false,
    ): array {
        $status = $forcePortalDefaults ? 'new' : ($validated['status'] ?? ($changeRequest?->status ?? 'new'));
        $cost = $forcePortalDefaults ? 0 : (float) $validated['cost'];
        $sellingPrice = $forcePortalDefaults ? 0 : (float) $validated['selling_price'];
        $progressPercentage = $forcePortalDefaults
            ? 0
            : $this->normalizeProgressPercentage(
                $status,
                (int) ($validated['progress_percentage'] ?? ($changeRequest?->progress_percentage ?? 0)),
            );
        $financials = FinancialMetrics::fromSellingPrice($sellingPrice, $cost);
        $timestamps = $this->statusTimestamps($status, $changeRequest);

        return [
            'project_id' => $project->id,
            'cr_number' => $forcePortalDefaults ? $this->nextChangeRequestNumber() : $validated['cr_number'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'request_type' => $validated['request_type'],
            'requested_by' => $forcePortalDefaults ? 'client' : $validated['requested_by'],
            'request_date' => $validated['request_date'],
            'project_status_at_creation' => $changeRequest?->project_status_at_creation ?? $project->status,
            'execution_context' => $validated['execution_context'],
            'estimated_delivery_date' => $validated['estimated_delivery_date'] ?? null,
            'actual_delivery_date' => $validated['actual_delivery_date'] ?? null,
            'status' => $status,
            'progress_percentage' => $progressPercentage,
            'notes' => $forcePortalDefaults ? null : ($validated['notes'] ?? null),
            'created_by' => $changeRequest?->created_by ?? $this->currentUser()?->id,
            'updated_by' => $this->currentUser()?->id,
            ...$financials,
            ...$timestamps,
        ];
    }

    private function storeAttachments(ChangeRequest $changeRequest, array $files): void
    {
        collect($files)
            ->filter(fn ($file) => $file instanceof UploadedFile)
            ->each(function (UploadedFile $file) use ($changeRequest): void {
                $path = PublicAssetStorage::store($file, 'change-requests/attachments');
                $originalName = $file->getClientOriginalName();

                $changeRequest->attachments()->create([
                    'title' => pathinfo($originalName, PATHINFO_FILENAME),
                    'file_name' => $originalName,
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize() ?: 0,
                    'category' => 'other',
                    'uploaded_by' => $this->currentUser()?->id,
                ]);
            });
    }

    private function reopenProjectIfRequested(Project $project, bool $shouldReopen): void
    {
        if (! $shouldReopen || ! $this->isClosedLikeProjectStatus($project->status)) {
            return;
        }

        $project->update([
            'status' => 'in_progress',
        ]);
    }

    private function transformIndexItem(ChangeRequest $changeRequest): array
    {
        $project = $changeRequest->project;
        $payload = [
            'id' => $changeRequest->id,
            'cr_number' => $changeRequest->cr_number,
            'title' => $changeRequest->title,
            'project_name' => $project?->name,
            'client_name' => $project?->client?->name,
            'request_type' => $changeRequest->request_type,
            'request_type_label' => ErpOptions::labels('change_request_request_types')[$changeRequest->request_type] ?? $changeRequest->request_type,
            'project_status_at_creation' => $changeRequest->project_status_at_creation,
            'project_status_at_creation_label' => ErpOptions::labels('project_statuses')[$changeRequest->project_status_at_creation] ?? $changeRequest->project_status_at_creation,
            'execution_context' => $changeRequest->execution_context,
            'execution_context_label' => ErpOptions::labels('change_request_execution_contexts')[$changeRequest->execution_context] ?? $changeRequest->execution_context,
            'selling_price' => (float) $changeRequest->selling_price,
            'status' => $changeRequest->status,
            'status_label' => ErpOptions::labels('change_request_statuses')[$changeRequest->status] ?? $changeRequest->status,
            'progress_percentage' => (int) $changeRequest->progress_percentage,
            'request_date' => $changeRequest->request_date?->toDateString(),
            'created_at' => $changeRequest->created_at?->toDateString(),
            'project_current_status' => $project?->status,
            'project_current_status_label' => $project ? (ErpOptions::labels('project_statuses')[$project->status] ?? $project->status) : null,
            'currency' => $project?->currency ?? 'EGP',
        ];

        if (! $this->isClientPortalUser()) {
            $payload['cost'] = (float) $changeRequest->cost;
            $payload['profit'] = (float) $changeRequest->profit;
        }

        return $payload;
    }

    private function transformDetails(ChangeRequest $changeRequest, Project $project): array
    {
        $approvedCrStatuses = $this->approvedStatuses();
        $projectStatusLabels = ErpOptions::labels('project_statuses');
        $projectApprovedCrTotal = (float) $project->changeRequests
            ->whereIn('status', $approvedCrStatuses)
            ->sum('selling_price');
        $otherApprovedCrTotal = (float) $project->changeRequests
            ->where('id', '!=', $changeRequest->id)
            ->whereIn('status', $approvedCrStatuses)
            ->sum('selling_price');
        $baseInvoicesTotal = (float) $project->invoices->whereNull('change_request_id')->sum('total');
        $crInvoicesTotal = (float) $project->invoices->whereNotNull('change_request_id')->sum('total');
        $baseClaimsTotal = (float) $project->claims->whereNull('change_request_id')->sum('total');
        $crClaimsTotal = (float) $project->claims->whereNotNull('change_request_id')->sum('total');
        $isClientPortal = $this->isClientPortalUser();

        $payload = [
            'id' => $changeRequest->id,
            'view_mode' => $isClientPortal ? 'client' : 'internal',
            'cr_number' => $changeRequest->cr_number,
            'title' => $changeRequest->title,
            'description' => $changeRequest->description,
            'request_type' => $changeRequest->request_type,
            'request_type_label' => ErpOptions::labels('change_request_request_types')[$changeRequest->request_type] ?? $changeRequest->request_type,
            'requested_by' => $changeRequest->requested_by,
            'requested_by_label' => ErpOptions::labels('change_request_requested_by')[$changeRequest->requested_by] ?? $changeRequest->requested_by,
            'request_date' => $changeRequest->request_date?->toDateString(),
            'project_status_at_creation' => $changeRequest->project_status_at_creation,
            'project_status_at_creation_label' => $projectStatusLabels[$changeRequest->project_status_at_creation] ?? $changeRequest->project_status_at_creation,
            'execution_context' => $changeRequest->execution_context,
            'execution_context_label' => ErpOptions::labels('change_request_execution_contexts')[$changeRequest->execution_context] ?? $changeRequest->execution_context,
            'selling_price' => (float) $changeRequest->selling_price,
            'estimated_delivery_date' => $changeRequest->estimated_delivery_date?->toDateString(),
            'actual_delivery_date' => $changeRequest->actual_delivery_date?->toDateString(),
            'status' => $changeRequest->status,
            'status_label' => ErpOptions::labels('change_request_statuses')[$changeRequest->status] ?? $changeRequest->status,
            'progress_percentage' => (int) $changeRequest->progress_percentage,
            'notes' => $isClientPortal ? null : $changeRequest->notes,
            'approved_at' => $changeRequest->approved_at?->toIso8601String(),
            'rejected_at' => $changeRequest->rejected_at?->toIso8601String(),
            'closed_at' => $changeRequest->closed_at?->toIso8601String(),
            'created_by' => $changeRequest->creator?->name,
            'updated_by' => $changeRequest->updater?->name,
            'can_issue_invoice' => $changeRequest->isApprovedForBilling() && ! $changeRequest->isRejected(),
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'status' => $project->status,
                'status_label' => $projectStatusLabels[$project->status] ?? $project->status,
                'is_closed_like' => $this->isClosedLikeProjectStatus($project->status),
                'currency' => $project->currency,
                'currency_label' => ErpOptions::labels('project_currencies')[$project->currency] ?? $project->currency,
                'client' => [
                    'id' => $project->client?->id,
                    'name' => $project->client?->name,
                    'company_name' => $project->client?->company_name,
                    'phone' => $project->client?->phone,
                    'email' => $project->client?->email,
                ],
            ],
            'attachments' => $isClientPortal
                ? []
                : $changeRequest->attachments->map(fn ($attachment) => [
                    'id' => $attachment->id,
                    'title' => $attachment->title,
                    'file_name' => $attachment->file_name,
                    'file_type' => $attachment->file_type,
                    'file_size' => $attachment->file_size,
                    'category' => $attachment->category,
                    'category_label' => ErpOptions::labels('change_request_attachment_categories')[$attachment->category] ?? $attachment->category,
                    'notes' => $attachment->notes,
                    'url' => $attachment->fileUrl(),
                    'is_image' => $attachment->isImage(),
                    'uploaded_by' => $attachment->uploader?->name,
                ])->values(),
            'quotations' => $changeRequest->quotations->map(fn ($quotation) => [
                'id' => $quotation->id,
                'number' => $quotation->quotation_number,
                'issue_date' => $quotation->issue_date?->toDateString(),
                'status' => $quotation->status,
                'status_label' => ErpOptions::labels('quotation_statuses')[$quotation->status] ?? $quotation->status,
                'total' => (float) $quotation->total,
                'parent_number' => $quotation->parentQuotation?->quotation_number,
                'show_url' => route('quotations.show', $quotation),
                'print_url' => route('quotations.print', $quotation),
            ])->values(),
            'claims' => $changeRequest->claims->map(fn ($claim) => [
                'id' => $claim->id,
                'number' => $claim->claim_number,
                'issue_date' => $claim->issue_date?->toDateString(),
                'status' => $claim->status,
                'status_label' => ErpOptions::labels('claim_statuses')[$claim->status] ?? $claim->status,
                'total' => (float) $claim->total,
                'parent_number' => $claim->parentClaim?->claim_number,
                'show_url' => route('claims.show', $claim),
                'print_url' => route('claims.print', $claim),
            ])->values(),
            'invoices' => $changeRequest->invoices->map(fn ($invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->invoice_number,
                'issue_date' => $invoice->issue_date?->toDateString(),
                'status' => $invoice->status,
                'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
                'total' => (float) $invoice->total,
                'paid_amount' => (float) $invoice->paid_amount,
                'parent_number' => $invoice->parentInvoice?->invoice_number,
                'show_url' => route('invoices.show', $invoice),
                'print_url' => route('invoices.print', $invoice),
            ])->values(),
            'history' => collect([
                $changeRequest->approved_at ? ['label' => 'تم الاعتماد', 'timestamp' => $changeRequest->approved_at->toIso8601String()] : null,
                $changeRequest->rejected_at ? ['label' => 'تم الرفض', 'timestamp' => $changeRequest->rejected_at->toIso8601String()] : null,
                $changeRequest->closed_at ? ['label' => 'تم الإغلاق', 'timestamp' => $changeRequest->closed_at->toIso8601String()] : null,
            ])->filter()->values(),
            'summary' => [
                'base_project_value' => (float) $project->price,
                'this_change_request_value' => (float) $changeRequest->selling_price,
                'other_approved_change_requests_total' => $otherApprovedCrTotal,
                'approved_change_requests_total' => $projectApprovedCrTotal,
                'grand_total' => (float) $project->price + $projectApprovedCrTotal,
                'base_invoices_total' => $baseInvoicesTotal,
                'change_request_invoices_total' => $crInvoicesTotal,
                'base_claims_total' => $baseClaimsTotal,
                'change_request_claims_total' => $crClaimsTotal,
            ],
            'create_links' => [
                'quotation' => $isClientPortal ? null : route('quotations.create', [
                    'client_id' => $project->client_id,
                    'project_id' => $project->id,
                    'change_request_id' => $changeRequest->id,
                ]),
                'claim' => $isClientPortal ? null : route('claims.create', [
                    'client_id' => $project->client_id,
                    'project_id' => $project->id,
                    'change_request_id' => $changeRequest->id,
                ]),
                'invoice' => $isClientPortal ? null : route('invoices.create', [
                    'client_id' => $project->client_id,
                    'project_id' => $project->id,
                    'change_request_id' => $changeRequest->id,
                ]),
            ],
            'conversation' => [
                'store_url' => route('change-requests.messages.store', $changeRequest),
                'reply_mode' => $isClientPortal ? 'client' : 'internal',
                'message_types' => $isClientPortal
                    ? []
                    : collect(ErpOptions::select('change_request_message_types'))
                        ->whereNotIn('value', ['client_reply'])
                        ->values()
                        ->all(),
                'messages' => $changeRequest->messages->map(fn ($message) => [
                    'id' => $message->id,
                    'message_type' => $message->message_type,
                    'message_type_label' => ErpOptions::labels('change_request_message_types')[$message->message_type] ?? $message->message_type,
                    'body' => $message->body,
                    'sender_name' => $message->sender?->name ?: ($message->isFromClient() ? 'العميل' : 'الإدارة'),
                    'sender_role' => $message->sender_role,
                    'sender_role_label' => $message->isFromClient() ? 'العميل' : 'الإدارة',
                    'is_from_client' => $message->isFromClient(),
                    'created_at' => $message->created_at?->toIso8601String(),
                    'attachments' => $message->attachments->map(fn ($attachment) => [
                        'id' => $attachment->id,
                        'title' => $attachment->title,
                        'file_name' => $attachment->file_name,
                        'file_size' => $attachment->file_size,
                        'file_type' => $attachment->file_type,
                        'is_image' => $attachment->isImage(),
                        'is_inline_previewable' => $attachment->isInlinePreviewable(),
                        'view_url' => route('change-request-message-attachments.show', $attachment),
                        'uploaded_by' => $attachment->uploader?->name,
                    ])->values(),
                ])->values(),
            ],
        ];

        if (! $isClientPortal) {
            $payload['cost'] = (float) $changeRequest->cost;
            $payload['profit'] = (float) $changeRequest->profit;
            $payload['profit_percentage'] = (float) $changeRequest->profit_percentage;
            $payload['project']['price'] = (float) $project->price;
            $payload['project']['cost'] = (float) $project->cost;
            $payload['project']['profit'] = (float) $project->profit;
            $payload['project']['profit_percentage'] = (float) $project->profit_percentage;
        }

        return $payload;
    }

    private function transformFormData(ChangeRequest $changeRequest): array
    {
        return [
            'id' => $changeRequest->id,
            'project_id' => $changeRequest->project_id,
            'cr_number' => $changeRequest->cr_number,
            'title' => $changeRequest->title,
            'description' => $changeRequest->description,
            'request_type' => $changeRequest->request_type,
            'requested_by' => $changeRequest->requested_by,
            'request_date' => $changeRequest->request_date?->toDateString(),
            'project_status_at_creation' => $changeRequest->project_status_at_creation,
            'project_status_at_creation_label' => ErpOptions::labels('project_statuses')[$changeRequest->project_status_at_creation] ?? $changeRequest->project_status_at_creation,
            'execution_context' => $changeRequest->execution_context,
            'cost' => (float) $changeRequest->cost,
            'selling_price' => (float) $changeRequest->selling_price,
            'profit' => (float) $changeRequest->profit,
            'profit_percentage' => (float) $changeRequest->profit_percentage,
            'estimated_delivery_date' => $changeRequest->estimated_delivery_date?->toDateString(),
            'actual_delivery_date' => $changeRequest->actual_delivery_date?->toDateString(),
            'status' => $changeRequest->status,
            'progress_percentage' => (int) $changeRequest->progress_percentage,
            'notes' => $changeRequest->notes,
            'project' => [
                'id' => $changeRequest->project?->id,
                'name' => $changeRequest->project?->name,
                'status' => $changeRequest->project?->status,
                'status_label' => $changeRequest->project ? (ErpOptions::labels('project_statuses')[$changeRequest->project->status] ?? $changeRequest->project->status) : null,
                'is_closed_like' => $changeRequest->project ? $this->isClosedLikeProjectStatus($changeRequest->project->status) : false,
                'client_name' => $changeRequest->project?->client?->name,
            ],
            'attachments' => $changeRequest->attachments->map(fn ($attachment) => [
                'id' => $attachment->id,
                'title' => $attachment->title,
                'file_name' => $attachment->file_name,
                'file_size' => $attachment->file_size,
                'url' => $attachment->fileUrl(),
                'is_image' => $attachment->isImage(),
                'delete_url' => route('change-request-attachments.destroy', $attachment),
            ])->values(),
        ];
    }

    private function projectOptions(?int $visibleClientId = null): array
    {
        return Project::query()
            ->with('client:id,name')
            ->when($visibleClientId, fn ($query) => $query->where('client_id', $visibleClientId))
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
                'is_closed_like' => $this->isClosedLikeProjectStatus($project->status),
            ])
            ->values()
            ->all();
    }

    private function nextChangeRequestNumber(): string
    {
        $prefix = 'CR-'.now()->format('Ymd');
        $sequence = ChangeRequest::query()
            ->where('cr_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }

    private function defaultExecutionContext(?string $projectStatus): string
    {
        if ($projectStatus === 'closed') {
            return 'after_closure';
        }

        if (in_array($projectStatus, ['completed', 'delivered'], true)) {
            return 'after_delivery';
        }

        return 'during_execution';
    }

    private function statusTimestamps(string $status, ?ChangeRequest $changeRequest = null): array
    {
        return [
            'approved_at' => in_array($status, $this->approvedStatuses(), true)
                ? ($changeRequest?->approved_at ?? now())
                : null,
            'rejected_at' => $status === 'rejected'
                ? ($changeRequest?->rejected_at ?? now())
                : null,
            'closed_at' => $status === 'closed'
                ? ($changeRequest?->closed_at ?? now())
                : null,
        ];
    }

    private function normalizeProgressPercentage(string $status, int $progressPercentage): int
    {
        $progressPercentage = max(0, min(100, $progressPercentage));

        if (in_array($status, ['completed', 'invoiced', 'closed'], true)) {
            return 100;
        }

        return $progressPercentage;
    }

    private function applyWorkflowStatusUpdate(
        ChangeRequest $changeRequest,
        string $status,
        int $progressPercentage,
    ): void {
        $previousStatus = $changeRequest->status;
        $previousProgress = (int) $changeRequest->progress_percentage;
        $normalizedProgress = $this->normalizeProgressPercentage($status, $progressPercentage);

        $changeRequest->update([
            'status' => $status,
            'progress_percentage' => $normalizedProgress,
            'updated_by' => $this->currentUser()?->id,
            ...$this->statusTimestamps($status, $changeRequest),
        ]);

        $changeRequest->refresh();

        if ($this->currentUser()) {
            $this->portalNotifications()->notifyClientChangeRequestUpdated(
                $changeRequest,
                $this->currentUser(),
                $previousStatus,
                $previousProgress,
            );
        }
    }

    private function approvedStatuses(): array
    {
        return ['approved', 'in_progress', 'completed', 'invoiced', 'closed'];
    }

    private function isClosedLikeProjectStatus(?string $status): bool
    {
        return in_array($status, ['completed', 'delivered', 'closed'], true);
    }
}
