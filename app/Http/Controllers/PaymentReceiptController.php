<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentReceiptRequest;
use App\Http\Requests\UpdatePaymentReceiptRequest;
use App\Models\PaymentReceipt;
use App\Models\ProjectPayment;
use App\Services\ClaimSettlementService;
use App\Services\CompanyAccountLedgerService;
use App\Support\ErpOptions;
use App\Support\PaymentMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class PaymentReceiptController extends Controller
{
    public function __construct(
        private readonly ClaimSettlementService $claimSettlementService,
        private readonly CompanyAccountLedgerService $companyAccountLedgerService,
    ) {
    }

    public function create(ProjectPayment $projectPayment): Response
    {
        $this->ensureInternalUser();
        $projectPayment->load(['project.client', 'stage', 'claim.companyAccount', 'claim.invoices', 'claim.invoiceBySchedule']);
        $invoice = $projectPayment->claim?->invoices->first() ?: $projectPayment->claim?->invoiceBySchedule;

        return Inertia::render('PaymentReceipts/Create', [
            'project' => [
                'id' => $projectPayment->project->id,
                'name' => $projectPayment->project->name,
                'client_name' => $projectPayment->project->client?->name,
                'currency' => $projectPayment->project->currency,
                'currency_label' => ErpOptions::labels('project_currencies')[$projectPayment->project->currency] ?? $projectPayment->project->currency,
            ],
            'payment' => [
                'id' => $projectPayment->id,
                'title' => $projectPayment->title,
                'amount' => (float) $projectPayment->amount,
                'paid_amount' => (float) $projectPayment->paid_amount,
                'remaining_amount' => (float) $projectPayment->remaining_amount,
                'stage_name' => $projectPayment->stage?->name,
            ],
            'claim' => $projectPayment->claim
                ? [
                    'id' => $projectPayment->claim->id,
                    'claim_number' => $projectPayment->claim->claim_number,
                    'title' => $projectPayment->claim->title,
                    'status' => $projectPayment->claim->status,
                    'status_label' => ErpOptions::labels('claim_statuses')[$projectPayment->claim->status] ?? $projectPayment->claim->status,
                    'paid_amount' => (float) $projectPayment->claim->paid_amount,
                    'remaining_amount' => (float) $projectPayment->claim->remaining_amount,
                    'company_account_id' => $projectPayment->claim->company_account_id,
                ]
                : null,
            'invoice' => $invoice
                ? [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'paid_amount' => (float) $invoice->paid_amount,
                    'due_amount' => (float) $invoice->due_amount,
                    'status' => $invoice->status,
                    'status_label' => ErpOptions::labels('invoice_statuses')[$invoice->status] ?? $invoice->status,
                ]
                : null,
            'companyAccounts' => $this->companyAccountLedgerService->selectionOptions(
                $projectPayment->currency ?: $projectPayment->project->currency,
                $projectPayment->claim?->company_account_id,
            ),
            'paymentMethods' => ErpOptions::select('payment_methods'),
            'defaults' => [
                'receipt_number' => $this->nextReceiptNumber(),
                'receipt_date' => now()->toDateString(),
                'company_account_id' => $projectPayment->claim?->company_account_id ?: '',
            ],
        ]);
    }

    public function store(StorePaymentReceiptRequest $request, ProjectPayment $projectPayment): RedirectResponse
    {
        $this->ensureInternalUser();

        $receipt = DB::transaction(function () use ($request, $projectPayment): PaymentReceipt {
            $projectPayment->loadMissing(['project', 'claim.invoices', 'claim.invoiceBySchedule']);

            $validated = $request->validated();
            $claim = $projectPayment->claim;
            $invoice = $claim?->invoices->first() ?: $claim?->invoiceBySchedule;

            $this->syncClaimAndInvoiceAccount($claim, $invoice, (int) $validated['company_account_id']);

            $receipt = $projectPayment->receipts()->create([
                ...$validated,
                'project_id' => $projectPayment->project_id,
                'client_id' => $projectPayment->project->client_id,
                'claim_id' => $claim?->id,
                'invoice_id' => $invoice?->id,
                'currency' => $projectPayment->currency ?: $projectPayment->project->currency ?: 'EGP',
            ]);

            PaymentMetrics::sync($projectPayment->fresh('receipts'));
            $this->companyAccountLedgerService->syncReceiptCollection(
                $receipt->fresh(['companyAccount', 'claim', 'invoice', 'project', 'client']),
                $this->currentUser()?->id,
            );
            $this->claimSettlementService->syncFromPayment($projectPayment->fresh(['claim', 'receipts']));

            return $receipt;
        });

        $this->portalNotifications()->notifyClientReceiptRecorded(
            $receipt->fresh(['project', 'client']),
            $this->currentUser(),
        );

        return to_route('payment-receipts.show', $receipt)->with('success', 'تم إنشاء إيصال الاستلام بنجاح.');
    }

    public function show(PaymentReceipt $paymentReceipt): Response
    {
        $this->ensureClientAccess($paymentReceipt->client_id);
        $paymentReceipt->load(['payment.stage', 'project.client', 'claim.companyAccount', 'invoice.companyAccount', 'companyAccount']);

        return Inertia::render('PaymentReceipts/Show', [
            'receipt' => $this->transformReceipt($paymentReceipt),
            'company' => config('erp.company'),
        ]);
    }

    public function edit(PaymentReceipt $paymentReceipt): Response
    {
        $this->ensureInternalUser();
        $paymentReceipt->load(['payment.stage', 'project.client', 'claim.companyAccount', 'invoice', 'companyAccount']);

        return Inertia::render('PaymentReceipts/Edit', [
            'project' => [
                'id' => $paymentReceipt->project->id,
                'name' => $paymentReceipt->project->name,
                'client_name' => $paymentReceipt->project->client?->name,
                'currency' => $paymentReceipt->project->currency,
                'currency_label' => ErpOptions::labels('project_currencies')[$paymentReceipt->project->currency] ?? $paymentReceipt->project->currency,
            ],
            'payment' => [
                'id' => $paymentReceipt->payment->id,
                'title' => $paymentReceipt->payment->title,
                'amount' => (float) $paymentReceipt->payment->amount,
                'paid_amount' => (float) $paymentReceipt->payment->paid_amount,
                'remaining_amount' => (float) $paymentReceipt->payment->remaining_amount,
                'stage_name' => $paymentReceipt->payment->stage?->name,
            ],
            'claim' => $paymentReceipt->claim
                ? [
                    'id' => $paymentReceipt->claim->id,
                    'claim_number' => $paymentReceipt->claim->claim_number,
                    'title' => $paymentReceipt->claim->title,
                    'status' => $paymentReceipt->claim->status,
                    'status_label' => ErpOptions::labels('claim_statuses')[$paymentReceipt->claim->status] ?? $paymentReceipt->claim->status,
                    'paid_amount' => (float) $paymentReceipt->claim->paid_amount,
                    'remaining_amount' => (float) $paymentReceipt->claim->remaining_amount,
                    'company_account_id' => $paymentReceipt->claim->company_account_id,
                ]
                : null,
            'invoice' => $paymentReceipt->invoice
                ? [
                    'id' => $paymentReceipt->invoice->id,
                    'invoice_number' => $paymentReceipt->invoice->invoice_number,
                    'paid_amount' => (float) $paymentReceipt->invoice->paid_amount,
                    'due_amount' => (float) $paymentReceipt->invoice->due_amount,
                    'status' => $paymentReceipt->invoice->status,
                    'status_label' => ErpOptions::labels('invoice_statuses')[$paymentReceipt->invoice->status] ?? $paymentReceipt->invoice->status,
                ]
                : null,
            'receipt' => [
                'id' => $paymentReceipt->id,
                'receipt_number' => $paymentReceipt->receipt_number,
                'receipt_date' => $paymentReceipt->receipt_date?->toDateString(),
                'amount_received' => (float) $paymentReceipt->amount_received,
                'company_account_id' => $paymentReceipt->company_account_id,
                'payment_method' => $paymentReceipt->payment_method,
                'reference_number' => $paymentReceipt->reference_number,
                'received_by' => $paymentReceipt->received_by,
                'notes' => $paymentReceipt->notes,
            ],
            'companyAccounts' => $this->companyAccountLedgerService->selectionOptions(
                $paymentReceipt->currency ?: $paymentReceipt->project?->currency ?: 'EGP',
                $paymentReceipt->company_account_id,
            ),
            'paymentMethods' => ErpOptions::select('payment_methods'),
        ]);
    }

    public function update(UpdatePaymentReceiptRequest $request, PaymentReceipt $paymentReceipt): RedirectResponse
    {
        $this->ensureInternalUser();

        DB::transaction(function () use ($request, $paymentReceipt): void {
            $paymentReceipt->loadMissing(['payment.claim.invoices', 'payment.claim.invoiceBySchedule', 'project']);

            $validated = $request->validated();
            $claim = $paymentReceipt->payment?->claim;
            $invoice = $claim?->invoices->first() ?: $claim?->invoiceBySchedule ?: $paymentReceipt->invoice;

            $this->syncClaimAndInvoiceAccount($claim, $invoice, (int) $validated['company_account_id']);

            $paymentReceipt->update([
                ...$validated,
                'claim_id' => $claim?->id,
                'invoice_id' => $invoice?->id,
                'currency' => $paymentReceipt->payment?->currency ?: $paymentReceipt->project?->currency ?: $paymentReceipt->currency ?: 'EGP',
            ]);

            $payment = $paymentReceipt->payment()->with(['receipts', 'claim'])->firstOrFail();
            PaymentMetrics::sync($payment);
            $this->companyAccountLedgerService->syncReceiptCollection(
                $paymentReceipt->fresh(['companyAccount', 'claim', 'invoice', 'project', 'client']),
                $this->currentUser()?->id,
            );
            $this->claimSettlementService->syncFromPayment($payment->fresh(['claim', 'receipts']));
        });

        return to_route('payment-receipts.show', $paymentReceipt)->with('success', 'تم تحديث الإيصال بنجاح.');
    }

    public function destroy(PaymentReceipt $paymentReceipt): RedirectResponse
    {
        $this->ensureInternalUser();

        $paymentReceipt->loadMissing(['payment.receipts', 'claim', 'invoice']);
        $payment = $paymentReceipt->payment()->with('receipts')->firstOrFail();
        $projectId = $paymentReceipt->project_id;

        DB::transaction(function () use ($paymentReceipt, $payment): void {
            $this->companyAccountLedgerService->deleteReceiptCollection($paymentReceipt);
            $paymentReceipt->delete();
            PaymentMetrics::sync($payment->fresh('receipts'));
            $this->claimSettlementService->syncFromPayment($payment->fresh(['claim', 'receipts']));
        });

        return to_route('projects.show', $projectId)->with('success', 'تم حذف الإيصال بنجاح.');
    }

    public function print(PaymentReceipt $paymentReceipt): View
    {
        $this->ensureClientAccess($paymentReceipt->client_id);
        $paymentReceipt->load(['payment.stage', 'project.client', 'claim.companyAccount', 'invoice.companyAccount', 'companyAccount']);

        return view('print.payment-receipt', [
            'receipt' => $this->transformReceipt($paymentReceipt),
            'company' => config('erp.company'),
        ]);
    }

    private function transformReceipt(PaymentReceipt $paymentReceipt): array
    {
        $companyAccount = $paymentReceipt->companyAccount ?: $paymentReceipt->claim?->companyAccount ?: $paymentReceipt->invoice?->companyAccount;
        $currency = $paymentReceipt->currency ?: ($paymentReceipt->project?->currency ?? 'EGP');
        $isClientPortal = $this->isClientPortalUser();

        return [
            'id' => $paymentReceipt->id,
            'receipt_number' => $paymentReceipt->receipt_number,
            'receipt_date' => $paymentReceipt->receipt_date?->toDateString(),
            'amount_received' => (float) $paymentReceipt->amount_received,
            'currency' => $currency,
            'payment_method' => $paymentReceipt->payment_method,
            'payment_method_label' => ErpOptions::labels('payment_methods')[$paymentReceipt->payment_method] ?? $paymentReceipt->payment_method,
            'reference_number' => $paymentReceipt->reference_number,
            'received_by' => $isClientPortal ? null : $paymentReceipt->received_by,
            'notes' => $isClientPortal ? null : $paymentReceipt->notes,
            'project' => [
                'id' => $paymentReceipt->project?->id,
                'name' => $paymentReceipt->project?->name,
                'currency' => $paymentReceipt->project?->currency ?? 'EGP',
                'currency_label' => ErpOptions::labels('project_currencies')[$paymentReceipt->project?->currency ?? 'EGP'] ?? ($paymentReceipt->project?->currency ?? 'EGP'),
            ],
            'client' => [
                'id' => $paymentReceipt->project?->client?->id,
                'name' => $paymentReceipt->project?->client?->name,
                'company_name' => $paymentReceipt->project?->client?->company_name,
                'phone' => $paymentReceipt->project?->client?->phone,
                'email' => $paymentReceipt->project?->client?->email,
            ],
            'payment' => [
                'id' => $paymentReceipt->payment?->id,
                'title' => $paymentReceipt->payment?->title,
                'amount' => (float) ($paymentReceipt->payment?->amount ?? 0),
                'stage_name' => $paymentReceipt->payment?->stage?->name,
            ],
            'claim' => $paymentReceipt->claim
                ? [
                    'id' => $paymentReceipt->claim->id,
                    'claim_number' => $paymentReceipt->claim->claim_number,
                    'title' => $paymentReceipt->claim->title,
                    'status' => $paymentReceipt->claim->status,
                    'status_label' => ErpOptions::labels('claim_statuses')[$paymentReceipt->claim->status] ?? $paymentReceipt->claim->status,
                ]
                : null,
            'invoice' => $paymentReceipt->invoice
                ? [
                    'id' => $paymentReceipt->invoice->id,
                    'invoice_number' => $paymentReceipt->invoice->invoice_number,
                    'status' => $paymentReceipt->invoice->status,
                    'status_label' => ErpOptions::labels('invoice_statuses')[$paymentReceipt->invoice->status] ?? $paymentReceipt->invoice->status,
                ]
                : null,
            'company_account' => (! $isClientPortal && $companyAccount)
                ? [
                    'id' => $companyAccount->id,
                    'name' => $companyAccount->name,
                    'account_type' => $companyAccount->account_type,
                    'account_type_label' => ErpOptions::labels('company_account_types')[$companyAccount->account_type] ?? $companyAccount->account_type,
                    'beneficiary_name' => $companyAccount->beneficiary_name,
                    'bank_name' => $companyAccount->bank_name,
                    'account_number' => $companyAccount->account_number,
                    'iban' => $companyAccount->iban,
                    'currency' => $companyAccount->currency,
                    'currency_label' => ErpOptions::labels('project_currencies')[$companyAccount->currency] ?? $companyAccount->currency,
                    'notes' => $companyAccount->notes,
                ]
                : null,
            'currency_label' => ErpOptions::labels('project_currencies')[$currency] ?? $currency,
            'print_url' => route('payment-receipts.print', $paymentReceipt),
        ];
    }

    private function nextReceiptNumber(): string
    {
        $prefix = 'REC-'.now()->format('Ymd');
        $sequence = PaymentReceipt::query()
            ->where('receipt_number', 'like', $prefix.'-%')
            ->count() + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }

    private function syncClaimAndInvoiceAccount($claim, $invoice, int $companyAccountId): void
    {
        if ($claim && ! $claim->company_account_id) {
            $claim->forceFill([
                'company_account_id' => $companyAccountId,
            ])->save();
        }

        if ($invoice && ! $invoice->company_account_id) {
            $invoice->forceFill([
                'company_account_id' => $companyAccountId,
            ])->save();
        }
    }
}
