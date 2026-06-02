<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectPaymentRequest;
use App\Http\Requests\UpdateProjectPaymentRequest;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Services\ClaimSettlementService;
use App\Services\ClientPortfolioService;
use App\Support\ErpOptions;
use App\Support\PaymentMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProjectPaymentController extends Controller
{
    public function __construct(
        private readonly ClientPortfolioService $portfolioService,
        private readonly ClaimSettlementService $claimSettlementService,
    ) {
    }

    public function create(Project $project): Response
    {
        $this->ensureInternalUser();
        $project->load('client');

        return Inertia::render('Projects/Payments/Create', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
                'client_name' => $project->client?->name,
                'currency' => $project->currency,
                'price' => (float) $project->price,
            ],
            'stages' => $project->stages()->get(['id', 'name']),
            'claims' => $this->portfolioService->claimOptionsForProject($project),
            'paymentTypes' => ErpOptions::select('payment_types'),
            'paymentStatuses' => ErpOptions::select('payment_statuses'),
            'defaults' => [
                'claim_id' => '',
                'status' => 'not_due',
                'paid_amount' => 0,
            ],
        ]);
    }

    public function store(StoreProjectPaymentRequest $request, Project $project): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $project): void {
            $payment = $project->payments()->create(
                $this->paymentPayload($request->validated(), $project),
            );

            $this->claimSettlementService->syncFromPayment($payment->load('claim'));
        });

        return to_route('projects.show', $project)->with('success', 'تمت إضافة الدفعة بنجاح.');
    }

    public function edit(ProjectPayment $projectPayment): Response
    {
        $this->ensureInternalUser();
        $projectPayment->load(['project.client', 'project.stages', 'stage', 'claim']);

        return Inertia::render('Projects/Payments/Edit', [
            'project' => [
                'id' => $projectPayment->project->id,
                'name' => $projectPayment->project->name,
                'client_name' => $projectPayment->project->client?->name,
                'currency' => $projectPayment->project->currency,
                'price' => (float) $projectPayment->project->price,
            ],
            'payment' => [
                'id' => $projectPayment->id,
                'project_stage_id' => $projectPayment->project_stage_id,
                'claim_id' => $projectPayment->claim_id,
                'title' => $projectPayment->title,
                'payment_type' => $projectPayment->payment_type,
                'amount' => (float) $projectPayment->amount,
                'percentage' => $projectPayment->percentage !== null ? (float) $projectPayment->percentage : null,
                'due_date' => $projectPayment->due_date?->toDateString(),
                'paid_date' => $projectPayment->paid_date?->toDateString(),
                'paid_amount' => (float) $projectPayment->paid_amount,
                'remaining_amount' => (float) $projectPayment->remaining_amount,
                'status' => $projectPayment->status,
                'notes' => $projectPayment->notes,
                'receipts_count' => $projectPayment->receipts()->count(),
            ],
            'stages' => $projectPayment->project->stages->map(fn ($stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
            ])->values(),
            'claims' => $this->portfolioService->claimOptionsForProject(
                $projectPayment->project,
                $projectPayment->claim_id,
            ),
            'paymentTypes' => ErpOptions::select('payment_types'),
            'paymentStatuses' => ErpOptions::select('payment_statuses'),
        ]);
    }

    public function update(UpdateProjectPaymentRequest $request, ProjectPayment $projectPayment): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $projectPayment): void {
            $previousClaimId = $projectPayment->claim_id;

            $projectPayment->update(
                $this->paymentPayload($request->validated(), $projectPayment->project, $projectPayment),
            );

            if ($projectPayment->receipts()->exists()) {
                PaymentMetrics::sync($projectPayment->fresh('receipts'));
            }

            $this->claimSettlementService->syncFromPayment(
                $projectPayment->fresh(['claim', 'receipts']),
                $previousClaimId,
            );
        });

        return to_route('projects.show', $projectPayment->project_id)->with('success', 'تم تحديث الدفعة بنجاح.');
    }

    public function destroy(ProjectPayment $projectPayment): RedirectResponse
    {
        $this->ensureInternalUser();

        $projectId = $projectPayment->project_id;
        $claimId = $projectPayment->claim_id;

        $projectPayment->delete();
        $this->claimSettlementService->syncFromPayment(null, $claimId);

        return to_route('projects.show', $projectId)->with('success', 'تم حذف الدفعة بنجاح.');
    }

    private function paymentPayload(array $validated, Project $project, ?ProjectPayment $payment = null): array
    {
        $amount = round((float) $validated['amount'], 2);
        $paidAmount = round((float) ($validated['paid_amount'] ?? 0), 2);

        if ($payment && $payment->receipts()->exists()) {
            $paidAmount = round((float) $payment->receipts()->sum('amount_received'), 2);
        }

        $paidAmount = min($paidAmount, $amount);

        return [
            ...$validated,
            'currency' => $project->currency ?: 'EGP',
            'percentage' => PaymentMetrics::percentage(
                $amount,
                (float) $project->price,
                isset($validated['percentage']) ? (float) $validated['percentage'] : null,
            ),
            'paid_amount' => $paidAmount,
            'remaining_amount' => PaymentMetrics::remaining($amount, $paidAmount),
            'paid_date' => $paidAmount > 0
                ? ($validated['paid_date'] ?? now()->toDateString())
                : null,
            'status' => PaymentMetrics::status(
                $amount,
                $paidAmount,
                $validated['due_date'] ?? null,
                $validated['status'] ?? null,
            ),
        ];
    }
}
