<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Contract;
use App\Models\ContractPaymentSchedule;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Models\ProjectCostPayment;
use App\Models\ProjectPayment;
use App\Models\Quotation;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardFinancialMetricsService
{
    public function __construct(
        private readonly CurrencyConversionService $currencyConversionService,
    ) {
    }

    public function buildFinancials(
        Builder $projectsQuery,
        Builder $projectPaymentsQuery,
        Builder $paymentReceiptsQuery,
        Builder $projectCostPaymentsQuery,
        Builder $quotationsQuery,
        Builder $contractsQuery,
        Builder $contractPaymentSchedulesQuery,
        Builder $claimsQuery,
        Builder $invoicesQuery,
        Carbon $today,
    ): array {
        $collections = $this->buildCollectionsDataset(
            paymentReceiptsQuery: $paymentReceiptsQuery,
            invoicesQuery: $invoicesQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            today: $today,
        );

        $costs = $this->buildCostsDataset(
            projectCostPaymentsQuery: $projectCostPaymentsQuery,
            projectsQuery: $projectsQuery,
            today: $today,
        );

        $outstanding = $this->buildOutstandingDataset(
            invoicesQuery: $invoicesQuery,
            claimsQuery: $claimsQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            contractPaymentSchedulesQuery: $contractPaymentSchedulesQuery,
            today: $today,
        );

        $contractual = $this->buildContractualDataset(
            contractsQuery: $contractsQuery,
            quotationsQuery: $quotationsQuery,
            projectsQuery: $projectsQuery,
            today: $today,
        );

        $contractualTotalEstimated = round((float) $contractual['rows']->where('conversion_failed', false)->sum('converted_amount'), 2);
        $realizedCollected = round((float) $collections['rows']->where('conversion_failed', false)->sum('converted_amount'), 2);
        $realizedCosts = round((float) $costs['rows']->where('conversion_failed', false)->sum('converted_amount'), 2);
        $estimatedOutstanding = round((float) $outstanding['rows']->where('conversion_failed', false)->sum('converted_amount'), 2);
        $realizedNet = round($realizedCollected - $realizedCosts, 2);

        $allRows = collect([
            $contractual['rows'],
            $collections['rows'],
            $costs['rows'],
            $outstanding['rows'],
        ])->flatten(1);

        $fallbackConversions = $allRows
            ->filter(fn (array $row) => ($row['requested_date'] ?? null) !== ($row['effective_date'] ?? null))
            ->count();

        $failedConversions = $allRows->where('conversion_failed', true)->count();

        $notes = [
            'جميع المؤشرات المالية التحليلية في هذه اللوحة معروضة بالجنيه المصري EGP فقط.',
            'القيم المحققة تعتمد أولًا على التحصيلات والحركات الفعلية، ثم تستخدم بيانات الفواتير ودفعات المشاريع عند غياب سجلات التحصيل المستقلة.',
            'القيمة التعاقدية والمتبقي يعرضان كمؤشرات تقديرية منفصلة ولا يتم خلطهما مع الربح المحقق.',
            sprintf('القيم التقديرية غير المحققة تم تحويلها بسعر يوم %s.', $today->translatedFormat('d F Y')),
            ...$collections['notes'],
            ...$costs['notes'],
            ...$outstanding['notes'],
            ...$contractual['notes'],
        ];

        if ($fallbackConversions > 0) {
            $notes[] = sprintf('تم استخدام أقرب سعر سابق متاح للصرف في %d حركة لعدم توفر سعر في نفس اليوم.', $fallbackConversions);
        }

        if ($failedConversions > 0) {
            $notes[] = sprintf('تعذر تحويل %d حركة مالية لعدم توفر سعر صرف أو لوجود مشكلة اتصال، لذلك لم تدخل هذه الحركات في الإجماليات التحليلية.', $failedConversions);
        }

        return [
            'display_currency' => 'EGP',
            'conversion_provider' => $this->currencyConversionService->providerName(),
            'realized_collected_egp' => $realizedCollected,
            'realized_costs_egp' => $realizedCosts,
            'realized_profit_egp' => $realizedNet > 0 ? $realizedNet : 0.0,
            'realized_loss_egp' => $realizedNet < 0 ? abs($realizedNet) : 0.0,
            'estimated_outstanding_egp' => $estimatedOutstanding,
            'contractual_total_estimated_egp' => $contractualTotalEstimated,
            'currency_conversion_notes' => array_values(array_unique($notes)),
            'costs_label' => $costs['label'],
            'collections_source' => $collections['source'],
            'costs_source' => $costs['source'],
            'outstanding_source' => $outstanding['source'],
            'contractual_source' => $contractual['source'],
        ];
    }

    public function buildTrendChart(
        Builder $paymentReceiptsQuery,
        Builder $projectPaymentsQuery,
        Builder $projectCostPaymentsQuery,
        Builder $projectsQuery,
        Builder $invoicesQuery,
        array $range,
        Carbon $today,
    ): array {
        $collections = $this->buildCollectionsDataset(
            paymentReceiptsQuery: $paymentReceiptsQuery,
            invoicesQuery: $invoicesQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            today: $today,
            from: $range['from'],
            to: $range['to'],
        );

        $costs = $this->buildCostsDataset(
            projectCostPaymentsQuery: $projectCostPaymentsQuery,
            projectsQuery: $projectsQuery,
            today: $today,
            from: $range['from'],
            to: $range['to'],
        );

        $collectionsSeries = $this->seriesFromConvertedRows($collections['rows'], $range);
        $costsSeries = $this->seriesFromConvertedRows($costs['rows'], $range);

        return [
            'categories' => $range['labels'],
            'series' => [
                ['key' => 'collections_realized', 'name' => 'التحصيل المحتسب', 'data' => $collectionsSeries],
                ['key' => 'costs_realized', 'name' => $costs['label'], 'data' => $costsSeries],
                [
                    'key' => 'net_realized',
                    'name' => 'الصافي الحالي',
                    'data' => collect($collectionsSeries)
                        ->map(fn (float $value, int $index) => round($value - ($costsSeries[$index] ?? 0), 2))
                        ->all(),
                ],
            ],
        ];
    }

    public function buildClaimsCollectionsChart(
        Builder $claimsQuery,
        Builder $projectPaymentsQuery,
        Builder $paymentReceiptsQuery,
        Builder $invoicesQuery,
        Builder $contractPaymentSchedulesQuery,
        array $range,
        Carbon $today,
    ): array {
        $claimsRows = $this->convertMoneyRows(
            rows: $this->filterRowsByDate(
                (clone $claimsQuery)
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->get(['id', 'issue_date', 'due_date', 'total', 'currency']),
                fn (Claim $claim) => $claim->issue_date ?: $claim->due_date ?: $today,
                $range['from'],
                $range['to'],
            ),
            bucketDateResolver: fn (Claim $claim) => $claim->issue_date ?: $claim->due_date ?: $today,
            conversionDateResolver: fn () => $today,
            currencyResolver: fn (Claim $claim) => $claim->currency,
            amountResolver: fn (Claim $claim) => (float) $claim->total,
        );

        $collections = $this->buildCollectionsDataset(
            paymentReceiptsQuery: $paymentReceiptsQuery,
            invoicesQuery: $invoicesQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            today: $today,
            from: $range['from'],
            to: $range['to'],
        );

        $outstanding = $this->buildOutstandingDataset(
            invoicesQuery: $invoicesQuery,
            claimsQuery: $claimsQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            contractPaymentSchedulesQuery: $contractPaymentSchedulesQuery,
            today: $today,
            from: $range['from'],
            to: $range['to'],
        );

        return [
            'categories' => $range['labels'],
            'series' => [
                [
                    'key' => 'claims',
                    'name' => 'إجمالي المطالبات',
                    'data' => $this->seriesFromConvertedRows($claimsRows, $range),
                ],
                [
                    'key' => 'collected',
                    'name' => 'التحصيل المحتسب',
                    'data' => $this->seriesFromConvertedRows($collections['rows'], $range),
                ],
                [
                    'key' => 'remaining',
                    'name' => 'المتبقي التقديري',
                    'data' => $this->seriesFromConvertedRows($outstanding['rows'], $range),
                ],
            ],
        ];
    }

    public function buildPipelineChart(
        Builder $quotationsQuery,
        Builder $contractsQuery,
        Builder $projectsQuery,
        Builder $invoicesQuery,
        Builder $paymentReceiptsQuery,
        Builder $projectPaymentsQuery,
        array $activeStatuses,
        Carbon $today,
    ): array {
        $approvedContractStatuses = ['approved', 'active', 'completed'];

        $collections = $this->buildCollectionsDataset(
            paymentReceiptsQuery: $paymentReceiptsQuery,
            invoicesQuery: $invoicesQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            today: $today,
        );

        return [
            'items' => [
                [
                    'key' => 'quotations',
                    'label' => 'عروض الأسعار',
                    'value' => $this->sumConvertedRows($this->convertMoneyRows(
                        rows: (clone $quotationsQuery)
                            ->whereIn('status', ['sent', 'accepted'])
                            ->get(['total', 'currency', 'issue_date']),
                        bucketDateResolver: fn (Quotation $quotation) => $quotation->issue_date ?: $today,
                        conversionDateResolver: fn () => $today,
                        currencyResolver: fn (Quotation $quotation) => $quotation->currency,
                        amountResolver: fn (Quotation $quotation) => (float) $quotation->total,
                    )),
                    'count' => (clone $quotationsQuery)->whereIn('status', ['sent', 'accepted'])->count(),
                    'route' => route('quotations.index'),
                ],
                [
                    'key' => 'contracts',
                    'label' => 'العقود المعتمدة',
                    'value' => $this->sumConvertedRows($this->convertMoneyRows(
                        rows: (clone $contractsQuery)
                            ->whereIn('status', $approvedContractStatuses)
                            ->get(['total_amount', 'currency', 'contract_date']),
                        bucketDateResolver: fn (Contract $contract) => $contract->contract_date ?: $today,
                        conversionDateResolver: fn () => $today,
                        currencyResolver: fn (Contract $contract) => $contract->currency,
                        amountResolver: fn (Contract $contract) => (float) $contract->total_amount,
                    )),
                    'count' => (clone $contractsQuery)->whereIn('status', $approvedContractStatuses)->count(),
                    'route' => route('contracts.index'),
                ],
                [
                    'key' => 'active_projects',
                    'label' => 'المشاريع النشطة',
                    'value' => $this->sumConvertedRows($this->convertMoneyRows(
                        rows: (clone $projectsQuery)
                            ->whereIn('status', $activeStatuses)
                            ->get(['price', 'currency', 'start_date']),
                        bucketDateResolver: fn (Project $project) => $project->start_date ?: $today,
                        conversionDateResolver: fn () => $today,
                        currencyResolver: fn (Project $project) => $project->currency,
                        amountResolver: fn (Project $project) => (float) $project->price,
                    )),
                    'count' => (clone $projectsQuery)->whereIn('status', $activeStatuses)->count(),
                    'route' => route('projects.index'),
                ],
                [
                    'key' => 'issued_invoices',
                    'label' => 'الفواتير الصادرة',
                    'value' => $this->sumConvertedRows($this->convertMoneyRows(
                        rows: (clone $invoicesQuery)
                            ->whereNotIn('status', ['draft', 'cancelled'])
                            ->get(['total', 'currency', 'issue_date']),
                        bucketDateResolver: fn (Invoice $invoice) => $invoice->issue_date ?: $today,
                        conversionDateResolver: fn () => $today,
                        currencyResolver: fn (Invoice $invoice) => $invoice->currency,
                        amountResolver: fn (Invoice $invoice) => (float) $invoice->total,
                    )),
                    'count' => (clone $invoicesQuery)->whereNotIn('status', ['draft', 'cancelled'])->count(),
                    'route' => route('invoices.index'),
                ],
                [
                    'key' => 'collections',
                    'label' => 'التحصيل المحتسب',
                    'value' => $this->sumConvertedRows($collections['rows']),
                    'count' => $collections['document_count'],
                    'route' => route('invoices.index'),
                ],
            ],
        ];
    }

    private function buildCollectionsDataset(
        Builder $paymentReceiptsQuery,
        Builder $invoicesQuery,
        Builder $projectPaymentsQuery,
        Carbon $today,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $receiptRows = $this->filterRowsByDate(
            (clone $paymentReceiptsQuery)->get(['id', 'receipt_date', 'amount_received', 'currency']),
            fn (PaymentReceipt $receipt) => $receipt->receipt_date,
            $from,
            $to,
        );

        if ($receiptRows->isNotEmpty()) {
            return [
                'rows' => $this->convertMoneyRows(
                    rows: $receiptRows,
                    bucketDateResolver: fn (PaymentReceipt $receipt) => $receipt->receipt_date,
                    conversionDateResolver: fn (PaymentReceipt $receipt) => $receipt->receipt_date,
                    currencyResolver: fn (PaymentReceipt $receipt) => $receipt->currency,
                    amountResolver: fn (PaymentReceipt $receipt) => (float) $receipt->amount_received,
                ),
                'notes' => [
                    'تم احتساب المحصل المحقق من إيصالات التحصيل الفعلية المسجلة داخل النظام.',
                ],
                'source' => 'payment_receipts',
                'document_count' => $receiptRows->count(),
            ];
        }

        $invoiceRows = $this->filterRowsByDate(
            (clone $invoicesQuery)
                ->where('paid_amount', '>', 0)
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->get(['id', 'issue_date', 'due_date', 'paid_amount', 'currency', 'status']),
            fn (Invoice $invoice) => $this->invoiceCollectionDate($invoice, $today),
            $from,
            $to,
        );

        if ($invoiceRows->isNotEmpty()) {
            return [
                'rows' => $this->convertMoneyRows(
                    rows: $invoiceRows,
                    bucketDateResolver: fn (Invoice $invoice) => $this->invoiceCollectionDate($invoice, $today),
                    conversionDateResolver: fn (Invoice $invoice) => $this->invoiceCollectionDate($invoice, $today),
                    currencyResolver: fn (Invoice $invoice) => $invoice->currency,
                    amountResolver: fn (Invoice $invoice) => (float) $invoice->paid_amount,
                ),
                'notes' => [
                    'لا توجد إيصالات تحصيل مستقلة مسجلة حاليًا، لذلك تم احتساب المحصل من المبالغ المسددة فعليًا داخل الفواتير باستخدام أقرب تاريخ متاح (الاستحقاق ثم الإصدار).',
                ],
                'source' => 'invoice_paid_amount',
                'document_count' => $invoiceRows->count(),
            ];
        }

        $projectPaymentRows = $this->filterRowsByDate(
            (clone $projectPaymentsQuery)
                ->where('paid_amount', '>', 0)
                ->whereNotIn('status', ['cancelled'])
                ->get(['id', 'paid_date', 'due_date', 'paid_amount', 'currency']),
            fn (ProjectPayment $payment) => $payment->paid_date ?: $payment->due_date ?: $today,
            $from,
            $to,
        );

        if ($projectPaymentRows->isNotEmpty()) {
            return [
                'rows' => $this->convertMoneyRows(
                    rows: $projectPaymentRows,
                    bucketDateResolver: fn (ProjectPayment $payment) => $payment->paid_date ?: $payment->due_date ?: $today,
                    conversionDateResolver: fn (ProjectPayment $payment) => $payment->paid_date ?: $payment->due_date ?: $today,
                    currencyResolver: fn (ProjectPayment $payment) => $payment->currency,
                    amountResolver: fn (ProjectPayment $payment) => (float) $payment->paid_amount,
                ),
                'notes' => [
                    'تم احتساب المحصل من دفعات المشاريع المسددة لأن الفواتير المسددة والإيصالات المستقلة غير مكتملة الربط في البيانات الحالية.',
                ],
                'source' => 'project_payments_paid_amount',
                'document_count' => $projectPaymentRows->count(),
            ];
        }

        return [
            'rows' => collect(),
            'notes' => [
                'لا توجد تحصيلات فعلية مسجلة في الإيصالات أو الفواتير أو دفعات المشاريع، لذلك يظهر المحصل المحقق بصفر.',
            ],
            'source' => 'none',
            'document_count' => 0,
        ];
    }

    private function buildCostsDataset(
        Builder $projectCostPaymentsQuery,
        Builder $projectsQuery,
        Carbon $today,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $notes = [];
        $source = 'none';
        $label = 'التكاليف المدفوعة';

        $actualCostRows = $this->filterRowsByDate(
            (clone $projectCostPaymentsQuery)->get(['id', 'project_id', 'paid_at', 'amount', 'currency']),
            fn (ProjectCostPayment $payment) => $payment->paid_at,
            $from,
            $to,
        );

        $convertedRows = $this->convertMoneyRows(
            rows: $actualCostRows,
            bucketDateResolver: fn (ProjectCostPayment $payment) => $payment->paid_at,
            conversionDateResolver: fn (ProjectCostPayment $payment) => $payment->paid_at,
            currencyResolver: fn (ProjectCostPayment $payment) => $payment->currency,
            amountResolver: fn (ProjectCostPayment $payment) => (float) $payment->amount,
        );

        if ($actualCostRows->isNotEmpty()) {
            $notes[] = 'تم احتساب التكاليف من حركات مدفوعات التكاليف الفعلية المسجلة لكل مشروع.';
            $source = 'project_cost_payments';
        }

        $projectsWithActualCost = $actualCostRows->pluck('project_id')->filter()->unique()->values();
        $fallbackProjectsQuery = (clone $projectsQuery)
            ->where('cost', '>', 0)
            ->whereNotIn('status', ['draft', 'cancelled']);

        if ($projectsWithActualCost->isNotEmpty()) {
            $fallbackProjectsQuery->whereNotIn('id', $projectsWithActualCost->all());
        }

        $fallbackProjects = $this->filterRowsByDate(
            $fallbackProjectsQuery->get(['id', 'cost', 'currency', 'start_date']),
            fn (Project $project) => $project->start_date ?: $today,
            $from,
            $to,
        );

        if ($fallbackProjects->isNotEmpty()) {
            $convertedRows = $convertedRows->concat($this->convertMoneyRows(
                rows: $fallbackProjects,
                bucketDateResolver: fn (Project $project) => $project->start_date ?: $today,
                conversionDateResolver: fn (Project $project) => $project->start_date ?: $today,
                currencyResolver: fn (Project $project) => $project->currency,
                amountResolver: fn (Project $project) => (float) $project->cost,
            ));

            $notes[] = 'لعدم وجود سجل مستقل لمدفوعات التكاليف في بعض المشاريع، تم اعتماد تكلفة المشروع المدخلة داخل النظام كتكلفة تشغيلية محتسبة بديلة.';
            $source = $source === 'project_cost_payments' ? 'hybrid' : 'project_cost_field';
            $label = 'تكاليف المشاريع المحتسبة';
        }

        if ($convertedRows->isEmpty()) {
            $notes[] = 'لا توجد تكاليف فعلية أو تشغيلية مسجلة يمكن احتسابها في الداش بورد حاليًا.';
        }

        return [
            'rows' => $convertedRows->values(),
            'notes' => $notes,
            'source' => $source,
            'label' => $label,
        ];
    }

    private function buildOutstandingDataset(
        Builder $invoicesQuery,
        Builder $claimsQuery,
        Builder $projectPaymentsQuery,
        Builder $contractPaymentSchedulesQuery,
        Carbon $today,
        ?Carbon $from = null,
        ?Carbon $to = null,
    ): array {
        $notes = [];
        $rows = collect();
        $sources = [];

        $invoiceOutstandingRows = $this->filterRowsByDate(
            (clone $invoicesQuery)
                ->where('due_amount', '>', 0)
                ->whereNotIn('status', ['draft', 'cancelled', 'paid'])
                ->get([
                    'id',
                    'contract_payment_schedule_id',
                    'contract_id',
                    'quotation_id',
                    'project_id',
                    'change_request_id',
                    'title',
                    'issue_date',
                    'due_date',
                    'due_amount',
                    'currency',
                ]),
            fn (Invoice $invoice) => $invoice->due_date ?: $invoice->issue_date ?: $today,
            $from,
            $to,
        );

        if ($invoiceOutstandingRows->isNotEmpty()) {
            $rows = $rows->concat($this->convertMoneyRows(
                rows: $invoiceOutstandingRows,
                bucketDateResolver: fn (Invoice $invoice) => $invoice->due_date ?: $invoice->issue_date ?: $today,
                conversionDateResolver: fn () => $today,
                currencyResolver: fn (Invoice $invoice) => $invoice->currency,
                amountResolver: fn (Invoice $invoice) => (float) $invoice->due_amount,
            ));

            $notes[] = 'تم احتساب المتبقي التقديري من المبالغ غير المسددة داخل الفواتير الصادرة وغير الملغاة.';
            $sources[] = 'invoices_due_amount';
        }

        $documentScheduleIds = collect()
            ->merge(
                (clone $invoicesQuery)
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->whereNotNull('contract_payment_schedule_id')
                    ->pluck('contract_payment_schedule_id')
            )
            ->merge(
                (clone $claimsQuery)
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->whereNotNull('contract_payment_schedule_id')
                    ->pluck('contract_payment_schedule_id')
            )
            ->filter()
            ->unique()
            ->values();

        $invoiceDocumentKeys = $invoiceOutstandingRows
            ->map(fn (Invoice $invoice) => $this->documentKey(
                scheduleId: $invoice->contract_payment_schedule_id,
                contractId: $invoice->contract_id,
                quotationId: $invoice->quotation_id,
                projectId: $invoice->project_id,
                changeRequestId: $invoice->change_request_id,
                title: $invoice->title,
            ))
            ->unique()
            ->values();

        $claimFallbackRows = $this->filterRowsByDate(
            (clone $claimsQuery)
                ->whereNotIn('status', ['draft', 'cancelled', 'paid'])
                ->get([
                    'id',
                    'contract_payment_schedule_id',
                    'contract_id',
                    'quotation_id',
                    'project_id',
                    'change_request_id',
                    'title',
                    'issue_date',
                    'due_date',
                    'total',
                    'currency',
                ]),
            fn (Claim $claim) => $claim->due_date ?: $claim->issue_date ?: $today,
            $from,
            $to,
        )->reject(function (Claim $claim) use ($documentScheduleIds, $invoiceDocumentKeys) {
            if ($claim->contract_payment_schedule_id && $documentScheduleIds->contains($claim->contract_payment_schedule_id)) {
                return true;
            }

            return $invoiceDocumentKeys->contains($this->documentKey(
                scheduleId: $claim->contract_payment_schedule_id,
                contractId: $claim->contract_id,
                quotationId: $claim->quotation_id,
                projectId: $claim->project_id,
                changeRequestId: $claim->change_request_id,
                title: $claim->title,
            ));
        })->values();

        if ($claimFallbackRows->isNotEmpty()) {
            $rows = $rows->concat($this->convertMoneyRows(
                rows: $claimFallbackRows,
                bucketDateResolver: fn (Claim $claim) => $claim->due_date ?: $claim->issue_date ?: $today,
                conversionDateResolver: fn () => $today,
                currencyResolver: fn (Claim $claim) => $claim->currency,
                amountResolver: fn (Claim $claim) => (float) $claim->total,
            ));

            $notes[] = 'أضيفت المطالبات المفتوحة كذمم تقديرية عندما لا توجد فاتورة مقابلة لنفس الدفعة أو المستند.';
            $sources[] = 'claims_total_fallback';
        }

        $claimIdsWithDocuments = collect()
            ->merge($claimFallbackRows->pluck('id'))
            ->merge(
                (clone $claimsQuery)
                    ->whereNotIn('status', ['draft', 'cancelled'])
                    ->pluck('id')
            )
            ->filter()
            ->unique()
            ->values();

        $projectPaymentFallbackRows = $this->filterRowsByDate(
            (clone $projectPaymentsQuery)
                ->where('remaining_amount', '>', 0)
                ->whereNotIn('status', ['cancelled', 'paid'])
                ->get(['id', 'claim_id', 'project_id', 'title', 'remaining_amount', 'currency', 'due_date']),
            fn (ProjectPayment $payment) => $payment->due_date ?: $today,
            $from,
            $to,
        )->reject(function (ProjectPayment $payment) use ($claimIdsWithDocuments) {
            return $payment->claim_id && $claimIdsWithDocuments->contains($payment->claim_id);
        })->values();

        if ($projectPaymentFallbackRows->isNotEmpty()) {
            $rows = $rows->concat($this->convertMoneyRows(
                rows: $projectPaymentFallbackRows,
                bucketDateResolver: fn (ProjectPayment $payment) => $payment->due_date ?: $today,
                conversionDateResolver: fn () => $today,
                currencyResolver: fn (ProjectPayment $payment) => $payment->currency,
                amountResolver: fn (ProjectPayment $payment) => (float) $payment->remaining_amount,
            ));

            $notes[] = 'دُعمت الذمم التقديرية أيضًا من دفعات المشاريع المفتوحة عند غياب فاتورة أو مطالبة مقابلة في نفس المشروع.';
            $sources[] = 'project_payments_remaining_fallback';
        }

        $scheduleFallbackRows = $this->filterRowsByDate(
            (clone $contractPaymentSchedulesQuery)
                ->with('contract:id,currency')
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->get(['id', 'contract_id', 'title', 'amount', 'due_date', 'status']),
            fn (ContractPaymentSchedule $schedule) => $schedule->due_date ?: $today,
            $from,
            $to,
        )->reject(fn (ContractPaymentSchedule $schedule) => $documentScheduleIds->contains($schedule->id))
            ->values();

        if ($scheduleFallbackRows->isNotEmpty()) {
            $rows = $rows->concat($this->convertMoneyRows(
                rows: $scheduleFallbackRows,
                bucketDateResolver: fn (ContractPaymentSchedule $schedule) => $schedule->due_date ?: $today,
                conversionDateResolver: fn () => $today,
                currencyResolver: fn (ContractPaymentSchedule $schedule) => $schedule->contract?->currency,
                amountResolver: fn (ContractPaymentSchedule $schedule) => (float) $schedule->amount,
            ));

            $notes[] = 'تم دعم المتبقي التقديري من دفعات العقود غير المفوترة أو غير المطالب بها بعد.';
            $sources[] = 'contract_payment_schedules_fallback';
        }

        if ($rows->isEmpty()) {
            $notes[] = 'لا توجد ذمم مفتوحة حالية في الفواتير أو المطالبات أو دفعات العقود، لذلك يظهر المتبقي التقديري بصفر.';
        }

        return [
            'rows' => $rows->values(),
            'notes' => $notes,
            'source' => implode('+', $sources) ?: 'none',
        ];
    }

    private function buildContractualDataset(
        Builder $contractsQuery,
        Builder $quotationsQuery,
        Builder $projectsQuery,
        Carbon $today,
    ): array {
        $notes = [];
        $approvedContractStatuses = ['approved', 'active', 'completed'];

        $contractRows = $this->convertMoneyRows(
            rows: (clone $contractsQuery)
                ->whereIn('status', $approvedContractStatuses)
                ->get(['id', 'quotation_id', 'total_amount', 'currency', 'contract_date', 'approved_at', 'activated_at']),
            bucketDateResolver: fn (Contract $contract) => $contract->approved_at ?: $contract->activated_at ?: $contract->contract_date ?: $today,
            conversionDateResolver: fn () => $today,
            currencyResolver: fn (Contract $contract) => $contract->currency,
            amountResolver: fn (Contract $contract) => (float) $contract->total_amount,
        );

        $quotationProjectMap = (clone $quotationsQuery)
            ->whereNotNull('project_id')
            ->get(['id', 'project_id'])
            ->pluck('project_id', 'id');

        $coveredProjectIds = collect()
            ->merge((clone $projectsQuery)->whereNotNull('contract_id')->pluck('id'))
            ->merge(
                (clone $contractsQuery)
                    ->whereIn('status', $approvedContractStatuses)
                    ->whereNotNull('quotation_id')
                    ->pluck('quotation_id')
                    ->map(fn ($quotationId) => $quotationProjectMap->get($quotationId))
                    ->filter()
            )
            ->unique()
            ->values();

        $legacyProjectsQuery = (clone $projectsQuery)
            ->where('price', '>', 0)
            ->whereNotIn('status', ['draft', 'cancelled']);

        if ($coveredProjectIds->isNotEmpty()) {
            $legacyProjectsQuery->whereNotIn('id', $coveredProjectIds->all());
        }

        $legacyProjectRows = $this->convertMoneyRows(
            rows: $legacyProjectsQuery->get(['id', 'price', 'currency', 'start_date']),
            bucketDateResolver: fn (Project $project) => $project->start_date ?: $today,
            conversionDateResolver: fn () => $today,
            currencyResolver: fn (Project $project) => $project->currency,
            amountResolver: fn (Project $project) => (float) $project->price,
        );

        if ($legacyProjectRows->isNotEmpty()) {
            $notes[] = 'تم دعم القيمة التعاقدية التقديرية بمشاريع قديمة لا تزال تعمل داخل النظام دون ربط تعاقدي مكتمل.';
        }

        if ($contractRows->isEmpty() && $legacyProjectRows->isEmpty()) {
            $notes[] = 'لا توجد عقود معتمدة أو مشاريع قديمة قابلة للاحتساب ضمن القيمة التعاقدية التقديرية.';
        }

        return [
            'rows' => $contractRows->concat($legacyProjectRows)->values(),
            'notes' => $notes,
            'source' => $legacyProjectRows->isNotEmpty() ? 'contracts+legacy_projects' : 'contracts',
        ];
    }

    private function sumConvertedRows(Collection $rows): float
    {
        return round((float) $rows->where('conversion_failed', false)->sum('converted_amount'), 2);
    }

    private function seriesFromConvertedRows(Collection $rows, array $range): array
    {
        $series = collect($range['keys'])->mapWithKeys(fn (string $key) => [$key => 0.0])->all();

        foreach ($rows as $row) {
            if (($row['conversion_failed'] ?? false) === true) {
                continue;
            }

            $date = Carbon::parse((string) $row['bucket_date']);
            $bucketKey = $range['granularity'] === 'month'
                ? $date->startOfMonth()->toDateString()
                : $date->toDateString();

            if (array_key_exists($bucketKey, $series)) {
                $series[$bucketKey] = round($series[$bucketKey] + (float) $row['converted_amount'], 2);
            }
        }

        return array_values($series);
    }

    private function convertMoneyRows(
        Collection $rows,
        callable $bucketDateResolver,
        callable $conversionDateResolver,
        callable $currencyResolver,
        callable $amountResolver,
    ): Collection {
        return $rows->map(function ($row) use ($bucketDateResolver, $conversionDateResolver, $currencyResolver, $amountResolver) {
            $bucketDate = $bucketDateResolver($row);
            $conversionDate = $conversionDateResolver($row);
            $amount = round((float) $amountResolver($row), 2);

            if (! $bucketDate || ! $conversionDate || $amount <= 0) {
                return null;
            }

            try {
                $conversion = $this->currencyConversionService->convertToEgp(
                    amount: $amount,
                    sourceCurrency: (string) ($currencyResolver($row) ?: 'EGP'),
                    date: $conversionDate,
                );

                return [
                    'bucket_date' => Carbon::parse($bucketDate)->toDateString(),
                    'requested_date' => $conversion['requested_date'],
                    'effective_date' => $conversion['effective_date'],
                    'converted_amount' => $conversion['converted_amount'],
                    'conversion_failed' => false,
                ];
            } catch (\Throwable $exception) {
                return [
                    'bucket_date' => Carbon::parse($bucketDate)->toDateString(),
                    'requested_date' => Carbon::parse($conversionDate)->toDateString(),
                    'effective_date' => Carbon::parse($conversionDate)->toDateString(),
                    'converted_amount' => 0.0,
                    'conversion_failed' => true,
                    'error' => $exception->getMessage(),
                ];
            }
        })->filter()->values();
    }

    private function filterRowsByDate(Collection $rows, callable $dateResolver, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        if (! $from || ! $to) {
            return $rows->values();
        }

        return $rows->filter(function ($row) use ($dateResolver, $from, $to) {
            $date = $dateResolver($row);

            if (! $date) {
                return false;
            }

            $carbon = Carbon::parse($date);

            return $carbon->betweenIncluded($from, $to);
        })->values();
    }

    private function invoiceCollectionDate(Invoice $invoice, Carbon $today): Carbon
    {
        if ($invoice->status === 'paid' && $invoice->due_date) {
            return Carbon::parse($invoice->due_date);
        }

        if ($invoice->issue_date) {
            return Carbon::parse($invoice->issue_date);
        }

        if ($invoice->due_date) {
            return Carbon::parse($invoice->due_date);
        }

        return $today->copy();
    }

    private function documentKey(
        ?int $scheduleId,
        ?int $contractId,
        ?int $quotationId,
        ?int $projectId,
        ?int $changeRequestId,
        ?string $title,
    ): string {
        if ($scheduleId) {
            return 'schedule:'.$scheduleId;
        }

        return implode('|', [
            $contractId ?: 'x',
            $quotationId ?: 'x',
            $projectId ?: 'x',
            $changeRequestId ?: 'x',
            mb_strtolower(trim((string) $title)),
        ]);
    }
}
