<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Contract;
use App\Models\Quotation;
use App\Models\User;
use App\Services\ContractWorkflowService;
use App\Support\DocumentTotals;
use Illuminate\Database\Seeder;

class ContractWorkflowDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@erp.local')->first();
        $approvedClient = Client::query()->where('email', 'hello@alnoor-client.test')->first();
        $activeClient = Client::query()->where('email', 'contact@masar-client.test')->first();

        if (! $admin || ! $approvedClient || ! $activeClient) {
            return;
        }

        $workflowService = app(ContractWorkflowService::class);

        $approvedQuotation = $this->upsertQuotation(
            ['quotation_number' => 'QUO-CNT-20260418-001'],
            [
                'client_id' => $approvedClient->id,
                'project_id' => null,
                'change_request_id' => null,
                'parent_quotation_id' => null,
                'title' => 'عرض سعر تطوير بوابة المشتريات الداخلية',
                'description' => 'عرض سعر لتطوير بوابة مشتريات عربية تشمل طلبات الشراء، اعتماد العروض، ولوحة متابعة داخلية.',
                'issue_date' => '2026-04-18',
                'valid_until' => '2026-05-05',
                'status' => 'accepted',
                'notes' => 'هذا العرض مقبول وجاهز للتحويل إلى عقد تجريبي داخل النظام.',
                'terms' => "1- يشمل التحليل والتصميم والتنفيذ.\n2- التسليم على بيئة اختبار أولاً.\n3- الدعم الفني لمدة 30 يوماً بعد التسليم.",
                'execution_period' => '9 أسابيع',
                'payment_terms' => '30% مقدمة، 40% بعد اعتماد المرحلة الوسطية، 30% عند التسليم.',
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ],
            [
                ['item_name' => 'تحليل المتطلبات', 'description' => 'ورش العمل وتوثيق رحلة الاستخدام.', 'quantity' => 1, 'unit_price' => 12000],
                ['item_name' => 'تصميم الواجهات', 'description' => 'تصميم واجهات عربية متوافقة مع تجربة العمل الداخلية.', 'quantity' => 1, 'unit_price' => 18000],
                ['item_name' => 'تطوير البوابة', 'description' => 'تنفيذ لوحة التحكم والربط الخلفي والتقارير.', 'quantity' => 1, 'unit_price' => 42000],
            ],
            3000,
            4050,
        );

        $activeQuotation = $this->upsertQuotation(
            ['quotation_number' => 'QUO-CNT-20260418-002'],
            [
                'client_id' => $activeClient->id,
                'project_id' => null,
                'change_request_id' => null,
                'parent_quotation_id' => null,
                'title' => 'عرض سعر نظام متابعة المشاريع التنفيذية',
                'description' => 'عرض سعر لبناء نظام متابعة مشاريع يشمل لوحة عربية، تنبيهات، وتقارير جاهزية التنفيذ.',
                'issue_date' => '2026-04-18',
                'valid_until' => '2026-05-08',
                'status' => 'accepted',
                'notes' => 'هذا العرض مقبول وسيولد مشروعاً تلقائياً عند تفعيل العقد المرتبط به.',
                'terms' => "1- تنفيذ على مرحلتين.\n2- الربط مع إدارة المستخدمين والتقارير.\n3- تدريب فريق التشغيل قبل الإطلاق.",
                'execution_period' => '12 أسبوعاً',
                'payment_terms' => '40% مقدمة، 30% بعد الإنجاز المرحلي، 30% قبل التسليم النهائي.',
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ],
            [
                ['item_name' => 'التحليل التشغيلي', 'description' => 'دراسة إجراءات متابعة المشاريع وإعداد النطاق.', 'quantity' => 1, 'unit_price' => 16000],
                ['item_name' => 'تصميم وتجربة الاستخدام', 'description' => 'بناء النماذج التفاعلية والهوية البصرية الداخلية.', 'quantity' => 1, 'unit_price' => 22000],
                ['item_name' => 'التطوير والتنفيذ', 'description' => 'تنفيذ النظام ولوحة التقارير وواجهات المتابعة.', 'quantity' => 1, 'unit_price' => 54000],
            ],
            2000,
            5400,
        );

        $approvedContract = $this->upsertContract($approvedQuotation, [
            'contract_number' => 'CNT-20260418-001',
            'title' => 'عقد تنفيذ بوابة المشتريات الداخلية',
            'description' => 'عقد مشتق من عرض السعر المقبول لتطوير بوابة المشتريات مع اعتماد الدفعات المرحلية.',
            'contract_date' => '2026-04-18',
            'start_date' => '2026-04-22',
            'expected_end_date' => '2026-06-24',
            'total_amount' => (float) $approvedQuotation->total,
            'status' => 'approved',
            'notes' => 'تم اعتماد العقد، لذا يجب أن تتولد المطالبات والفواتير دون إنشاء مشروع بعد.',
            'terms' => $approvedQuotation->terms,
            'payment_terms' => $approvedQuotation->payment_terms,
            'approved_at' => '2026-04-18 10:00:00',
            'activated_at' => null,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ], [
            [
                'title' => 'دفعة مقدمة',
                'description' => 'دفعة البداية لاعتماد انطلاق الأعمال.',
                'payment_type' => 'advance',
                'amount' => 21915,
                'percentage' => 30,
                'due_date' => '2026-04-25',
                'sort_order' => 1,
                'status' => 'ready',
                'notes' => 'تستحق مع بدء التنفيذ.',
            ],
            [
                'title' => 'دفعة مرحلة التصميم',
                'description' => 'دفعة اعتماد مرحلة التصميم والتجهيز للتنفيذ.',
                'payment_type' => 'milestone',
                'amount' => 29220,
                'percentage' => 40,
                'due_date' => '2026-05-20',
                'sort_order' => 2,
                'status' => 'ready',
                'notes' => 'تستحق بعد اعتماد النماذج.',
            ],
            [
                'title' => 'الدفعة النهائية',
                'description' => 'دفعة الإقفال والتسليم.',
                'payment_type' => 'final',
                'amount' => 21915,
                'percentage' => 30,
                'due_date' => '2026-06-24',
                'sort_order' => 3,
                'status' => 'ready',
                'notes' => 'تستحق عند التسليم النهائي.',
            ],
        ], $admin->id);

        $activeContract = $this->upsertContract($activeQuotation, [
            'contract_number' => 'CNT-20260418-002',
            'title' => 'عقد نظام متابعة المشاريع التنفيذية',
            'description' => 'عقد نشط لتوليد مشروع جديد مرتبط بالعقد وبعرض السعر والعميل.',
            'contract_date' => '2026-04-18',
            'start_date' => '2026-04-21',
            'expected_end_date' => '2026-07-15',
            'total_amount' => (float) $activeQuotation->total,
            'status' => 'active',
            'notes' => 'هذا العقد مفعل ويجب أن ينتج مشروعاً تلقائياً بالإضافة إلى المطالبات والفواتير.',
            'terms' => $activeQuotation->terms,
            'payment_terms' => $activeQuotation->payment_terms,
            'approved_at' => '2026-04-18 11:30:00',
            'activated_at' => '2026-04-18 15:00:00',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ], [
            [
                'title' => 'دفعة الانطلاق',
                'description' => 'دفعة البداية لتفعيل المشروع داخل النظام.',
                'payment_type' => 'advance',
                'amount' => 38160,
                'percentage' => 40,
                'due_date' => '2026-04-23',
                'sort_order' => 1,
                'status' => 'ready',
                'notes' => 'تستحق مع تفعيل العقد.',
            ],
            [
                'title' => 'دفعة الإنجاز المرحلي',
                'description' => 'دفعة بعد اكتمال المرحلة الوسطية من التطوير.',
                'payment_type' => 'milestone',
                'amount' => 28620,
                'percentage' => 30,
                'due_date' => '2026-05-30',
                'sort_order' => 2,
                'status' => 'ready',
                'notes' => 'مرتبطة باعتماد المرحلة الوسطية.',
            ],
            [
                'title' => 'دفعة التسليم النهائي',
                'description' => 'دفعة الإقفال قبل التسليم النهائي.',
                'payment_type' => 'final',
                'amount' => 28620,
                'percentage' => 30,
                'due_date' => '2026-07-15',
                'sort_order' => 3,
                'status' => 'ready',
                'notes' => 'تستحق قبل الإطلاق النهائي.',
            ],
        ], $admin->id);

        $workflowService->sync($approvedContract, $admin->id);
        $workflowService->sync($activeContract, $admin->id);
    }

    private function upsertQuotation(array $lookup, array $payload, array $items, float $discount = 0, float $tax = 0): Quotation
    {
        $normalizedItems = DocumentTotals::normalizeItems($items);
        $totals = DocumentTotals::totals($normalizedItems, $discount, $tax);

        $quotation = Quotation::query()->updateOrCreate($lookup, [
            ...$payload,
            'discount' => $discount,
            'tax' => $tax,
            ...$totals,
        ]);

        $quotation->items()->delete();
        $quotation->items()->createMany($normalizedItems);

        return $quotation->fresh(['items']);
    }

    private function upsertContract(Quotation $quotation, array $payload, array $schedules, int $actorId): Contract
    {
        $contract = Contract::query()->firstOrNew([
            'contract_number' => $payload['contract_number'],
        ]);

        $contract->fill([
            ...$payload,
            'client_id' => $quotation->client_id,
            'quotation_id' => $quotation->id,
            'created_by' => $contract->created_by ?: $actorId,
            'updated_by' => $actorId,
        ]);
        $contract->save();

        foreach ($schedules as $schedule) {
            $contract->paymentSchedules()->updateOrCreate(
                [
                    'contract_id' => $contract->id,
                    'sort_order' => $schedule['sort_order'],
                ],
                $schedule,
            );
        }

        return $contract->fresh([
            'quotation',
            'paymentSchedules',
            'project',
        ]);
    }
}
