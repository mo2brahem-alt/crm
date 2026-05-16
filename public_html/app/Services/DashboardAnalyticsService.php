<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractPaymentSchedule;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Models\ProjectCostPayment;
use App\Models\ProjectPayment;
use App\Models\Quotation;
use App\Support\ErpOptions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardAnalyticsService
{
    private const PERIODS = [
        '7d' => [
            'label' => 'آخر 7 أيام',
            'granularity' => 'day',
            'steps' => 7,
        ],
        '30d' => [
            'label' => 'آخر 30 يومًا',
            'granularity' => 'day',
            'steps' => 30,
        ],
        '12m' => [
            'label' => 'آخر 12 شهرًا',
            'granularity' => 'month',
            'steps' => 12,
        ],
    ];

    public function __construct(
        private readonly DashboardFinancialMetricsService $financialMetricsService,
        private readonly ClientPortfolioService $clientPortfolioService,
    ) {
    }

    public function normalizePeriod(?string $period): string
    {
        return array_key_exists($period, self::PERIODS) ? $period : '12m';
    }

    public function build(?int $visibleClientId, string $period, bool $isClientPortal = false): array
    {
        Carbon::setLocale('ar');

        $range = $this->makeRange($period);
        $today = Carbon::today();
        $activeStatuses = ['new', 'in_progress', 'on_hold'];
        $closedStatuses = ['completed', 'delivered', 'closed', 'cancelled'];

        $projectsQuery = $this->projectsQuery($visibleClientId);
        $projectPaymentsQuery = $this->projectPaymentsQuery($visibleClientId);
        $paymentReceiptsQuery = $this->paymentReceiptsQuery($visibleClientId);
        $projectCostPaymentsQuery = $this->projectCostPaymentsQuery($visibleClientId);
        $quotationsQuery = $this->quotationsQuery($visibleClientId);
        $contractsQuery = $this->contractsQuery($visibleClientId);
        $contractPaymentSchedulesQuery = $this->contractPaymentSchedulesQuery($visibleClientId);
        $claimsQuery = $this->claimsQuery($visibleClientId);
        $invoicesQuery = $this->invoicesQuery($visibleClientId);
        $nearDeliveryProjects = $this->nearDeliveryProjects($visibleClientId, $today, $closedStatuses);
        $dashboardFinancials = $this->financialMetricsService->buildFinancials(
            projectsQuery: clone $projectsQuery,
            projectPaymentsQuery: clone $projectPaymentsQuery,
            paymentReceiptsQuery: clone $paymentReceiptsQuery,
            projectCostPaymentsQuery: clone $projectCostPaymentsQuery,
            quotationsQuery: clone $quotationsQuery,
            contractsQuery: clone $contractsQuery,
            contractPaymentSchedulesQuery: clone $contractPaymentSchedulesQuery,
            claimsQuery: clone $claimsQuery,
            invoicesQuery: clone $invoicesQuery,
            today: $today,
        );

        $baseStats = [
            'clientsCount' => $visibleClientId
                ? Client::query()->whereKey($visibleClientId)->count()
                : Client::query()->count(),
            'projectsCount' => (clone $projectsQuery)->count(),
            'ongoingProjects' => (clone $projectsQuery)->whereIn('status', $activeStatuses)->count(),
            'delayedProjects' => (clone $projectsQuery)
                ->whereDate('expected_delivery_date', '<', $today)
                ->whereNotIn('status', $closedStatuses)
                ->count(),
            'completedProjects' => (clone $projectsQuery)->whereIn('status', ['completed', 'delivered', 'closed'])->count(),
            'contractualTotalEstimatedEgp' => $dashboardFinancials['contractual_total_estimated_egp'],
            'realizedCollectedEgp' => $dashboardFinancials['realized_collected_egp'],
            'estimatedOutstandingEgp' => $dashboardFinancials['estimated_outstanding_egp'],
            'nearDeliveryProjects' => count($nearDeliveryProjects),
        ];

        $stats = $isClientPortal
            ? $baseStats
            : [
                ...$baseStats,
                'realizedCostsEgp' => $dashboardFinancials['realized_costs_egp'],
                'realizedProfitEgp' => $dashboardFinancials['realized_profit_egp'],
                'realizedLossEgp' => $dashboardFinancials['realized_loss_egp'],
            ];

        $clientPortal = $visibleClientId ? $this->buildClientPortal($visibleClientId) : null;

        if ($isClientPortal) {
            return [
                'filters' => [
                    'period' => $period,
                ],
                'clientPortal' => $clientPortal,
                'period' => [
                    'value' => $period,
                    'label' => self::PERIODS[$period]['label'],
                    'from' => $range['from']->toDateString(),
                    'to' => $range['to']->toDateString(),
                ],
                'periodOptions' => collect(self::PERIODS)
                    ->map(fn (array $config, string $value) => [
                        'value' => $value,
                        'label' => $config['label'],
                    ])
                    ->values()
                    ->all(),
                'stats' => $stats,
                'dashboardFinancials' => [
                    'currency_conversion_notes' => $dashboardFinancials['currency_conversion_notes'],
                ],
                'charts' => [],
                'recentProjects' => [],
                'nearDeliveryProjects' => [],
            ];
        }

        return [
            'filters' => [
                'period' => $period,
            ],
            'clientPortal' => $clientPortal,
            'period' => [
                'value' => $period,
                'label' => self::PERIODS[$period]['label'],
                'from' => $range['from']->toDateString(),
                'to' => $range['to']->toDateString(),
            ],
            'periodOptions' => collect(self::PERIODS)
                ->map(fn (array $config, string $value) => [
                    'value' => $value,
                    'label' => $config['label'],
                ])
                ->values()
                ->all(),
            'stats' => $stats,
            'dashboardFinancials' => $dashboardFinancials,
            'charts' => [
                'trend' => $this->buildTrendChart(
                    paymentReceiptsQuery: clone $paymentReceiptsQuery,
                    projectPaymentsQuery: clone $projectPaymentsQuery,
                    projectCostPaymentsQuery: clone $projectCostPaymentsQuery,
                    projectsQuery: clone $projectsQuery,
                    invoicesQuery: clone $invoicesQuery,
                    range: $range,
                    today: $today,
                ),
                'projectStatus' => $this->buildProjectStatusChart(clone $projectsQuery),
                'invoiceStatus' => $this->buildInvoiceStatusChart(clone $invoicesQuery),
                'financialOverview' => $this->buildFinancialOverviewChart(
                    financials: $dashboardFinancials,
                ),
                'pipeline' => $this->buildPipelineChart(
                    quotationsQuery: clone $quotationsQuery,
                    contractsQuery: clone $contractsQuery,
                    projectsQuery: clone $projectsQuery,
                    invoicesQuery: clone $invoicesQuery,
                    paymentReceiptsQuery: clone $paymentReceiptsQuery,
                    projectPaymentsQuery: clone $projectPaymentsQuery,
                    activeStatuses: $activeStatuses,
                    today: $today,
                ),
                'claimsCollections' => $this->buildClaimsCollectionsChart(
                    claimsQuery: clone $claimsQuery,
                    projectPaymentsQuery: clone $projectPaymentsQuery,
                    paymentReceiptsQuery: clone $paymentReceiptsQuery,
                    invoicesQuery: clone $invoicesQuery,
                    contractPaymentSchedulesQuery: clone $contractPaymentSchedulesQuery,
                    range: $range,
                    today: $today,
                ),
            ],
            'recentProjects' => $this->recentProjects($visibleClientId),
            'nearDeliveryProjects' => $nearDeliveryProjects,
        ];
    }

    private function buildClientPortal(int $clientId): ?array
    {
        $client = Client::query()->find($clientId);

        if (! $client) {
            return null;
        }

        $profile = $this->clientPortfolioService->buildClientProfile($client);
        $recentDocuments = collect([
            ...collect($profile['financial']['claims'])->map(fn (array $claim) => [
                'id' => 'claim-'.$claim['id'],
                'type' => 'claim',
                'type_label' => 'مطالبة',
                'number' => $claim['claim_number'],
                'title' => $claim['title'],
                'date' => $claim['issue_date'],
                'project_name' => $claim['project_name'],
                'status_label' => $claim['status_label'],
                'show_url' => $claim['show_url'],
            ])->all(),
            ...collect($profile['financial']['invoices'])->map(fn (array $invoice) => [
                'id' => 'invoice-'.$invoice['id'],
                'type' => 'invoice',
                'type_label' => 'فاتورة',
                'number' => $invoice['invoice_number'],
                'title' => $invoice['title'],
                'date' => $invoice['issue_date'],
                'project_name' => $invoice['project_name'],
                'status_label' => $invoice['status_label'],
                'show_url' => $invoice['show_url'],
            ])->all(),
        ])
            ->filter(fn (array $document) => filled($document['date']))
            ->sortByDesc('date')
            ->take(6)
            ->values()
            ->all();

        return [
            'client' => $profile['client'],
            'summary' => $profile['summary'],
            'financial_totals_by_currency' => $profile['financial_totals_by_currency'],
            'projects' => collect($profile['projects'])->take(5)->values()->all(),
            'recent_documents' => $recentDocuments,
            'upcoming_dues' => collect($profile['financial']['upcoming_dues'])->take(5)->values()->all(),
        ];
    }

    private function buildTrendChart(
        Builder $paymentReceiptsQuery,
        Builder $projectPaymentsQuery,
        Builder $projectCostPaymentsQuery,
        Builder $projectsQuery,
        Builder $invoicesQuery,
        array $range,
        Carbon $today,
    ): array
    {
        return $this->financialMetricsService->buildTrendChart(
            paymentReceiptsQuery: $paymentReceiptsQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            projectCostPaymentsQuery: $projectCostPaymentsQuery,
            projectsQuery: $projectsQuery,
            invoicesQuery: $invoicesQuery,
            range: $range,
            today: $today,
        );
    }

    private function buildProjectStatusChart(Builder $projectsQuery): array
    {
        $counts = $projectsQuery
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'items' => collect(ErpOptions::labels('project_statuses'))
                ->map(fn (string $label, string $status) => [
                    'key' => $status,
                    'label' => $label,
                    'value' => (int) ($counts[$status] ?? 0),
                    'route' => route('projects.index', ['status' => $status]),
                ])
                ->values()
                ->all(),
        ];
    }

    private function buildInvoiceStatusChart(Builder $invoicesQuery): array
    {
        $counts = $invoicesQuery
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'items' => collect(ErpOptions::labels('invoice_statuses'))
                ->map(fn (string $label, string $status) => [
                    'key' => $status,
                    'label' => $label,
                    'value' => (int) ($counts[$status] ?? 0),
                    'route' => route('invoices.index', ['status' => $status]),
                ])
                ->values()
                ->all(),
        ];
    }

    private function buildFinancialOverviewChart(array $financials): array
    {
        return [
            'items' => [
                [
                    'key' => 'contractual_total_estimated',
                    'label' => 'القيمة التعاقدية التقديرية',
                    'value' => $financials['contractual_total_estimated_egp'],
                    'route' => route('projects.index'),
                ],
                [
                    'key' => 'realized_costs',
                    'label' => $financials['costs_label'] ?? 'التكاليف المدفوعة',
                    'value' => $financials['realized_costs_egp'],
                    'route' => route('projects.index'),
                ],
                [
                    'key' => 'realized_profit',
                    'label' => 'الربح المحقق',
                    'value' => $financials['realized_profit_egp'],
                    'route' => route('projects.index'),
                ],
                [
                    'key' => 'realized_loss',
                    'label' => 'الخسارة المحققة',
                    'value' => $financials['realized_loss_egp'],
                    'route' => route('projects.index'),
                ],
                [
                    'key' => 'realized_collected',
                    'label' => 'المحصل المحقق',
                    'value' => $financials['realized_collected_egp'],
                    'route' => route('projects.index'),
                ],
                [
                    'key' => 'estimated_outstanding',
                    'label' => 'المتبقي التقديري',
                    'value' => $financials['estimated_outstanding_egp'],
                    'route' => route('projects.index'),
                ],
            ],
        ];
    }

    private function buildPipelineChart(
        Builder $quotationsQuery,
        Builder $contractsQuery,
        Builder $projectsQuery,
        Builder $invoicesQuery,
        Builder $paymentReceiptsQuery,
        Builder $projectPaymentsQuery,
        array $activeStatuses,
        Carbon $today,
    ): array {
        return $this->financialMetricsService->buildPipelineChart(
            quotationsQuery: $quotationsQuery,
            contractsQuery: $contractsQuery,
            projectsQuery: $projectsQuery,
            invoicesQuery: $invoicesQuery,
            paymentReceiptsQuery: $paymentReceiptsQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            activeStatuses: $activeStatuses,
            today: $today,
        );
    }

    private function buildClaimsCollectionsChart(
        Builder $claimsQuery,
        Builder $projectPaymentsQuery,
        Builder $paymentReceiptsQuery,
        Builder $invoicesQuery,
        Builder $contractPaymentSchedulesQuery,
        array $range,
        Carbon $today,
    ): array
    {
        return $this->financialMetricsService->buildClaimsCollectionsChart(
            claimsQuery: $claimsQuery,
            projectPaymentsQuery: $projectPaymentsQuery,
            paymentReceiptsQuery: $paymentReceiptsQuery,
            invoicesQuery: $invoicesQuery,
            contractPaymentSchedulesQuery: $contractPaymentSchedulesQuery,
            range: $range,
            today: $today,
        );
    }

    private function recentProjects(?int $visibleClientId): array
    {
        return Project::query()
            ->with('client')
            ->withAvg('stages as stage_progress', 'progress_percentage')
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId))
            ->orderByDesc('start_date')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'client_name' => $project->client?->name,
                'status' => $project->status,
                'status_label' => ErpOptions::labels('project_statuses')[$project->status] ?? $project->status,
                'type_label' => ErpOptions::labels('project_types')[$project->type] ?? $project->type,
                'expected_delivery_date' => $project->expected_delivery_date?->toDateString(),
                'progress_percentage' => (int) round($project->stage_progress ?? 0),
                'show_url' => route('projects.show', $project),
            ])
            ->values()
            ->all();
    }

    private function nearDeliveryProjects(?int $visibleClientId, Carbon $today, array $closedStatuses): array
    {
        return Project::query()
            ->with('client')
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId))
            ->whereDate('expected_delivery_date', '>=', $today)
            ->whereDate('expected_delivery_date', '<=', $today->copy()->addDays(10))
            ->whereNotIn('status', $closedStatuses)
            ->orderBy('expected_delivery_date')
            ->take(5)
            ->get()
            ->map(fn (Project $project) => [
                'id' => $project->id,
                'name' => $project->name,
                'client_name' => $project->client?->name,
                'expected_delivery_date' => $project->expected_delivery_date?->toDateString(),
                'status' => $project->status,
                'status_label' => ErpOptions::labels('project_statuses')[$project->status] ?? $project->status,
                'show_url' => route('projects.show', $project),
            ])
            ->values()
            ->all();
    }

    private function projectsQuery(?int $visibleClientId): Builder
    {
        return Project::query()
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId));
    }

    private function projectPaymentsQuery(?int $visibleClientId): Builder
    {
        return ProjectPayment::query()
            ->when($visibleClientId, fn (Builder $query) => $query->whereHas('project', fn (Builder $projectQuery) => $projectQuery->where('client_id', $visibleClientId)));
    }

    private function paymentReceiptsQuery(?int $visibleClientId): Builder
    {
        return PaymentReceipt::query()
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId));
    }

    private function projectCostPaymentsQuery(?int $visibleClientId): Builder
    {
        return ProjectCostPayment::query()
            ->when($visibleClientId, fn (Builder $query) => $query->whereHas('project', fn (Builder $projectQuery) => $projectQuery->where('client_id', $visibleClientId)));
    }

    private function quotationsQuery(?int $visibleClientId): Builder
    {
        return Quotation::query()
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId));
    }

    private function contractsQuery(?int $visibleClientId): Builder
    {
        return Contract::query()
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId));
    }

    private function contractPaymentSchedulesQuery(?int $visibleClientId): Builder
    {
        return ContractPaymentSchedule::query()
            ->when($visibleClientId, fn (Builder $query) => $query->whereHas('contract', fn (Builder $contractQuery) => $contractQuery->where('client_id', $visibleClientId)));
    }

    private function claimsQuery(?int $visibleClientId): Builder
    {
        return Claim::query()
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId));
    }

    private function invoicesQuery(?int $visibleClientId): Builder
    {
        return Invoice::query()
            ->when($visibleClientId, fn (Builder $query) => $query->where('client_id', $visibleClientId));
    }

    private function makeRange(string $period): array
    {
        $config = self::PERIODS[$period];
        $today = Carbon::today();
        $buckets = [];

        if ($config['granularity'] === 'month') {
            $cursor = $today->copy()->startOfMonth()->subMonths($config['steps'] - 1);
            $end = $today->copy()->endOfMonth();

            for ($step = 0; $step < $config['steps']; $step++) {
                $bucketDate = $cursor->copy()->addMonths($step);
                $buckets[] = [
                    'key' => $bucketDate->copy()->startOfMonth()->toDateString(),
                    'label' => $bucketDate->copy()->locale('ar')->translatedFormat('F Y'),
                ];
            }

            return [
                'granularity' => 'month',
                'from' => $cursor->copy()->startOfMonth(),
                'to' => $end,
                'keys' => array_column($buckets, 'key'),
                'labels' => array_column($buckets, 'label'),
            ];
        }

        $start = $today->copy()->subDays($config['steps'] - 1)->startOfDay();

        for ($step = 0; $step < $config['steps']; $step++) {
            $bucketDate = $start->copy()->addDays($step);
            $buckets[] = [
                'key' => $bucketDate->toDateString(),
                'label' => $bucketDate->copy()->locale('ar')->translatedFormat('d M'),
            ];
        }

        return [
            'granularity' => 'day',
            'from' => $start,
            'to' => $today->copy()->endOfDay(),
            'keys' => array_column($buckets, 'key'),
            'labels' => array_column($buckets, 'label'),
        ];
    }

    private function seriesFromRows(Collection $rows, callable $dateResolver, callable $valueResolver, array $range): array
    {
        $series = collect($range['keys'])
            ->mapWithKeys(fn (string $key) => [$key => 0.0])
            ->all();

        foreach ($rows as $row) {
            $date = $dateResolver($row);

            if (! $date) {
                continue;
            }

            $bucketKey = $this->bucketKey($date, $range['granularity']);

            if (! array_key_exists($bucketKey, $series)) {
                continue;
            }

            $series[$bucketKey] = round($series[$bucketKey] + (float) $valueResolver($row), 2);
        }

        return array_values($series);
    }

    private function bucketKey(Carbon|string $date, string $granularity): string
    {
        $carbon = $date instanceof Carbon ? $date->copy() : Carbon::parse($date);

        return $granularity === 'month'
            ? $carbon->startOfMonth()->toDateString()
            : $carbon->toDateString();
    }
}
