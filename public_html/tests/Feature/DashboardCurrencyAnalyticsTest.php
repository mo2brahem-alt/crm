<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Models\ProjectCostPayment;
use App\Models\ProjectPayment;
use App\Services\DashboardAnalyticsService;
use App\Support\PaymentMetrics;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardCurrencyAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_financials_are_converted_to_egp_using_actual_dates(): void
    {
        Carbon::setTestNow('2026-04-19 10:00:00');

        Config::set('services.exchange_rates.api_url', 'https://api.frankfurter.dev/v2');
        Config::set('services.exchange_rates.lookback_days', 7);

        Http::fake(function (Request $request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?: '', $query);

            return match ($query['to'] ?? null) {
                '2026-04-02' => Http::response([
                    ['date' => '2026-04-02', 'base' => 'SAR', 'quote' => 'EGP', 'rate' => 14.4],
                ]),
                '2026-04-05' => Http::response([
                    ['date' => '2026-04-04', 'base' => 'SAR', 'quote' => 'EGP', 'rate' => 14.45],
                ]),
                '2026-04-10' => Http::response([
                    ['date' => '2026-04-10', 'base' => 'SAR', 'quote' => 'EGP', 'rate' => 14.5],
                ]),
                '2026-04-19' => Http::response([
                    ['date' => '2026-04-19', 'base' => 'SAR', 'quote' => 'EGP', 'rate' => 14.6],
                ]),
                default => Http::response([], 404),
            };
        });

        $client = Client::query()->create([
            'name' => 'عميل اختبار التحويل',
            'email' => 'dashboard-fx-test@erp.local',
        ]);

        $project = Project::query()->create([
            'client_id' => $client->id,
            'name' => 'مشروع بالريال',
            'slug' => 'sar-dashboard-test',
            'type' => 'system',
            'currency' => 'SAR',
            'price' => 5000,
            'cost' => 2000,
            'profit' => 3000,
            'profit_percentage' => 60,
            'start_date' => '2026-04-01',
            'status' => 'in_progress',
        ]);

        $payment = ProjectPayment::query()->create([
            'project_id' => $project->id,
            'title' => 'دفعة العقد',
            'payment_type' => 'milestone',
            'currency' => 'SAR',
            'amount' => 5000,
            'due_date' => '2026-04-25',
            'paid_amount' => 0,
            'remaining_amount' => 5000,
            'status' => 'not_due',
        ]);

        PaymentReceipt::query()->create([
            'project_payment_id' => $payment->id,
            'project_id' => $project->id,
            'client_id' => $client->id,
            'receipt_number' => 'REC-TEST-SAR-001',
            'receipt_date' => '2026-04-02',
            'amount_received' => 2500,
            'currency' => 'SAR',
            'payment_method' => 'bank_transfer',
        ]);

        PaymentReceipt::query()->create([
            'project_payment_id' => $payment->id,
            'project_id' => $project->id,
            'client_id' => $client->id,
            'receipt_number' => 'REC-TEST-SAR-002',
            'receipt_date' => '2026-04-10',
            'amount_received' => 1500,
            'currency' => 'SAR',
            'payment_method' => 'bank_transfer',
        ]);

        PaymentMetrics::sync($payment->fresh('receipts'));

        ProjectCostPayment::query()->create([
            'project_id' => $project->id,
            'title' => 'تكلفة خارجية',
            'amount' => 1000,
            'currency' => 'SAR',
            'paid_at' => '2026-04-05',
        ]);

        $result = app(DashboardAnalyticsService::class)->build(null, '30d');

        $this->assertSame(57750.0, $result['dashboardFinancials']['realized_collected_egp']);
        $this->assertSame(14450.0, $result['dashboardFinancials']['realized_costs_egp']);
        $this->assertSame(43300.0, $result['dashboardFinancials']['realized_profit_egp']);
        $this->assertSame(0.0, $result['dashboardFinancials']['realized_loss_egp']);
        $this->assertSame(14600.0, $result['dashboardFinancials']['estimated_outstanding_egp']);
        $this->assertSame(73000.0, $result['dashboardFinancials']['contractual_total_estimated_egp']);
        $this->assertTrue(collect($result['dashboardFinancials']['currency_conversion_notes'])->contains(fn ($note) => str_contains($note, 'أقرب سعر سابق')));
    }
}
