<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Models\ProjectCostPayment;
use App\Models\ProjectPayment;
use App\Support\PaymentMetrics;
use App\Support\ProjectMetrics;
use Illuminate\Database\Seeder;

class DashboardCurrencyAnalyticsSeeder extends Seeder
{
    public function run(): void
    {
        $client = Client::query()->updateOrCreate(
            ['email' => 'analytics-dashboard@erp.local'],
            [
                'name' => 'عميل التحليلات المالية',
                'company_name' => 'مجموعة التقارير متعددة العملات',
                'phone' => '+201000000777',
                'address' => 'القاهرة - مصر',
                'contact_person' => 'فريق التحليلات',
                'notes' => 'عميل تجريبي لشرح التحويل التاريخي داخل الداشبورد فقط.',
            ],
        );

        $projects = [
            'sar' => $this->upsertProject($client, [
                'slug' => 'dashboard-analytics-sar',
                'name' => 'منصة إدارة التوريد الإقليمي',
                'type' => 'system',
                'currency' => 'SAR',
                'price' => 5000,
                'cost' => 2000,
                'start_date' => '2026-04-01',
                'expected_delivery_date' => '2026-05-20',
                'status' => 'in_progress',
                'notes' => 'مشروع تجريبي بعملة الريال السعودي.',
            ]),
            'usd' => $this->upsertProject($client, [
                'slug' => 'dashboard-analytics-usd',
                'name' => 'بوابة التحليلات الدولية',
                'type' => 'website',
                'currency' => 'USD',
                'price' => 9000,
                'cost' => 3200,
                'start_date' => '2026-02-10',
                'expected_delivery_date' => '2026-04-30',
                'status' => 'in_progress',
                'notes' => 'مشروع تجريبي بعملة الدولار الأمريكي.',
            ]),
            'egp' => $this->upsertProject($client, [
                'slug' => 'dashboard-analytics-egp',
                'name' => 'منظومة العمليات المحلية',
                'type' => 'system',
                'currency' => 'EGP',
                'price' => 300000,
                'cost' => 160000,
                'start_date' => '2026-01-15',
                'expected_delivery_date' => '2026-03-30',
                'status' => 'delivered',
                'notes' => 'مشروع تجريبي بالجنيه المصري.',
            ]),
        ];

        $payments = [
            'sar_advance' => $this->upsertPayment($projects['sar'], [
                'title' => 'الدفعة الأولى',
                'payment_type' => 'advance',
                'currency' => 'SAR',
                'amount' => 2500,
                'due_date' => '2026-04-02',
            ]),
            'sar_final' => $this->upsertPayment($projects['sar'], [
                'title' => 'الدفعة الثانية',
                'payment_type' => 'final',
                'currency' => 'SAR',
                'amount' => 2500,
                'due_date' => '2026-04-15',
            ]),
            'usd_advance' => $this->upsertPayment($projects['usd'], [
                'title' => 'دفعة البداية',
                'payment_type' => 'advance',
                'currency' => 'USD',
                'amount' => 3000,
                'due_date' => '2026-02-11',
            ]),
            'usd_final' => $this->upsertPayment($projects['usd'], [
                'title' => 'دفعة الإكمال',
                'payment_type' => 'milestone',
                'currency' => 'USD',
                'amount' => 6000,
                'due_date' => '2026-03-21',
            ]),
            'egp_advance' => $this->upsertPayment($projects['egp'], [
                'title' => 'دفعة التشغيل',
                'payment_type' => 'advance',
                'currency' => 'EGP',
                'amount' => 120000,
                'due_date' => '2026-01-22',
            ]),
            'egp_final' => $this->upsertPayment($projects['egp'], [
                'title' => 'دفعة التسليم',
                'payment_type' => 'final',
                'currency' => 'EGP',
                'amount' => 180000,
                'due_date' => '2026-03-05',
            ]),
        ];

        $receipts = [
            ['payment' => $payments['sar_advance'], 'number' => 'REC-FX-SAR-001', 'date' => '2026-04-02', 'amount' => 2500],
            ['payment' => $payments['sar_final'], 'number' => 'REC-FX-SAR-002', 'date' => '2026-04-15', 'amount' => 1500],
            ['payment' => $payments['usd_advance'], 'number' => 'REC-FX-USD-001', 'date' => '2026-02-11', 'amount' => 3000],
            ['payment' => $payments['usd_final'], 'number' => 'REC-FX-USD-002', 'date' => '2026-03-21', 'amount' => 2500],
            ['payment' => $payments['egp_advance'], 'number' => 'REC-FX-EGP-001', 'date' => '2026-01-22', 'amount' => 120000],
            ['payment' => $payments['egp_final'], 'number' => 'REC-FX-EGP-002', 'date' => '2026-03-05', 'amount' => 60000],
        ];

        foreach ($receipts as $receipt) {
            PaymentReceipt::query()->updateOrCreate(
                ['receipt_number' => $receipt['number']],
                [
                    'project_payment_id' => $receipt['payment']->id,
                    'project_id' => $receipt['payment']->project_id,
                    'client_id' => $receipt['payment']->project->client_id,
                    'receipt_date' => $receipt['date'],
                    'amount_received' => $receipt['amount'],
                    'currency' => $receipt['payment']->currency,
                    'payment_method' => 'bank_transfer',
                    'received_by' => 'نظام التهيئة',
                ],
            );
        }

        foreach ($payments as $payment) {
            PaymentMetrics::sync($payment->fresh('receipts'));
        }

        $costPayments = [
            ['project' => $projects['sar'], 'title' => 'استضافة وخوادم', 'amount' => 1300, 'currency' => 'SAR', 'paid_at' => '2026-04-05', 'reference_number' => 'COST-SAR-001'],
            ['project' => $projects['sar'], 'title' => 'تكاملات خارجية', 'amount' => 700, 'currency' => 'SAR', 'paid_at' => '2026-04-14', 'reference_number' => 'COST-SAR-002'],
            ['project' => $projects['usd'], 'title' => 'تصميمات UI', 'amount' => 1800, 'currency' => 'USD', 'paid_at' => '2026-02-20', 'reference_number' => 'COST-USD-001'],
            ['project' => $projects['usd'], 'title' => 'خدمات API', 'amount' => 900, 'currency' => 'USD', 'paid_at' => '2026-03-25', 'reference_number' => 'COST-USD-002'],
            ['project' => $projects['egp'], 'title' => 'فريق التنفيذ', 'amount' => 90000, 'currency' => 'EGP', 'paid_at' => '2026-01-25', 'reference_number' => 'COST-EGP-001'],
            ['project' => $projects['egp'], 'title' => 'اختبارات وتشغيل', 'amount' => 40000, 'currency' => 'EGP', 'paid_at' => '2026-03-10', 'reference_number' => 'COST-EGP-002'],
        ];

        foreach ($costPayments as $entry) {
            ProjectCostPayment::query()->updateOrCreate(
                ['reference_number' => $entry['reference_number']],
                [
                    'project_id' => $entry['project']->id,
                    'title' => $entry['title'],
                    'amount' => $entry['amount'],
                    'currency' => $entry['currency'],
                    'paid_at' => $entry['paid_at'],
                    'vendor' => 'مورد تجريبي',
                ],
            );
        }
    }

    private function upsertProject(Client $client, array $payload): Project
    {
        $financials = ProjectMetrics::financials($payload['price'], $payload['cost']);

        return Project::query()->updateOrCreate(
            [
                'client_id' => $client->id,
                'slug' => $payload['slug'],
            ],
            [
                'client_id' => $client->id,
                'name' => $payload['name'],
                'slug' => $payload['slug'],
                'type' => $payload['type'],
                'currency' => $payload['currency'],
                'price' => $payload['price'],
                'cost' => $payload['cost'],
                'start_date' => $payload['start_date'],
                'expected_delivery_date' => $payload['expected_delivery_date'],
                'status' => $payload['status'],
                'notes' => $payload['notes'],
                ...$financials,
            ],
        );
    }

    private function upsertPayment(Project $project, array $payload): ProjectPayment
    {
        return ProjectPayment::query()->updateOrCreate(
            [
                'project_id' => $project->id,
                'title' => $payload['title'],
            ],
            [
                'project_id' => $project->id,
                'title' => $payload['title'],
                'payment_type' => $payload['payment_type'],
                'currency' => $payload['currency'],
                'amount' => $payload['amount'],
                'due_date' => $payload['due_date'],
                'paid_amount' => 0,
                'remaining_amount' => $payload['amount'],
                'status' => 'not_due',
            ],
        );
    }
}
