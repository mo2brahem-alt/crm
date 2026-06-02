<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\ProjectPayment;
use App\Models\ProjectStage;
use App\Models\Quotation;
use App\Models\User;
use App\Support\PublicAssetStorage;
use App\Support\DocumentTotals;
use App\Support\ProjectMetrics;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ErpDemoSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->seedUsers();
        $clients = $this->seedClients();
        $this->seedClientPortalUsers($clients);

        $projects = $this->seedProjects($clients);
        $stages = $this->seedStages($projects);

        $this->seedAttachments($projects, $users['admin']);

        $payments = $this->seedPayments($projects, $stages);
        $this->seedReceipts($payments, $users['staff']);

        $this->seedQuotations($clients, $projects);
        $this->seedInvoices($clients, $projects);
    }

    private function seedUsers(): array
    {
        $admin = $this->upsertUser(
            ['email' => 'admin@erp.local'],
            [
                'name' => 'مدير النظام',
                'password' => '0M@rP@ss2022',
                'role' => 'admin',
                'client_id' => null,
            ],
        );

        $staff = $this->upsertUser(
            ['email' => 'staff@erp.local'],
            [
                'name' => 'منسق المشاريع',
                'password' => 'Staff@12345',
                'role' => 'staff',
                'client_id' => null,
            ],
        );

        return [
            'admin' => $admin,
            'staff' => $staff,
        ];
    }

    private function seedClients(): array
    {
        $clients = [];

        $clientSeeds = [
            'noor' => [
                'name' => 'أحمد سالم',
                'company_name' => 'شركة النور للتقنية',
                'phone' => '+966500000001',
                'email' => 'hello@alnoor-client.test',
                'address' => 'الرياض، حي الياسمين',
                'contact_person' => 'أحمد سالم',
                'notes' => 'عميل يركز على تطوير المواقع ولوحات الإدارة الداخلية.',
            ],
            'masar' => [
                'name' => 'هناء خالد',
                'company_name' => 'مؤسسة المسار الرقمي',
                'phone' => '+966500000002',
                'email' => 'contact@masar-client.test',
                'address' => 'جدة، حي الروضة',
                'contact_person' => 'هناء خالد',
                'notes' => 'عميل يحتاج إلى تطبيقات موبايل وربط مع خدمات الدفع والتتبع.',
            ],
        ];

        foreach ($clientSeeds as $key => $payload) {
            $clients[$key] = Client::query()->updateOrCreate(
                ['email' => $payload['email']],
                $payload,
            );
        }

        return $clients;
    }

    private function seedClientPortalUsers(array $clients): void
    {
        $this->upsertUser(
            ['email' => 'portal.noor@erp.local'],
            [
                'name' => 'بوابة عميل النور',
                'password' => 'Client@12345',
                'role' => 'client',
                'client_id' => $clients['noor']->id,
            ],
        );

        $this->upsertUser(
            ['email' => 'portal.masar@erp.local'],
            [
                'name' => 'بوابة عميل المسار',
                'password' => 'Client@12345',
                'role' => 'client',
                'client_id' => $clients['masar']->id,
            ],
        );
    }

    private function seedProjects(array $clients): array
    {
        $logos = [
            'alnoor-services-platform' => $this->storePublicFile(
                'projects/logos/alnoor-services-platform.svg',
                $this->logoSvg('منصة النور', '#0f766e', '#134e4a'),
            ),
            'masar-delivery-mobile-app' => $this->storePublicFile(
                'projects/logos/masar-delivery-mobile-app.svg',
                $this->logoSvg('تطبيق مسار', '#0f172a', '#1d4ed8'),
            ),
            'clinic-booking-system' => $this->storePublicFile(
                'projects/logos/clinic-booking-system.svg',
                $this->logoSvg('نظام العيادات', '#7c2d12', '#fb923c'),
            ),
        ];

        $projectSeeds = [
            'noor-platform' => [
                'client' => $clients['noor'],
                'slug' => 'alnoor-services-platform',
                'name' => 'منصة النور للخدمات',
                'type' => 'website',
                'description' => 'منصة خدمات عربية تشمل لوحة تحكم، صفحات تسويقية، وربط مع بوابة طلبات العملاء.',
                'logo' => $logos['alnoor-services-platform']['path'],
                'price' => 75000,
                'cost' => 42000,
                'start_date' => '2026-03-01',
                'expected_delivery_date' => '2026-05-15',
                'actual_delivery_date' => null,
                'status' => 'in_progress',
                'notes' => 'المشروع في مرحلة التصميم المتقدم مع تجهيز واجهات الإدارة والبوابة العامة.',
            ],
            'masar-app' => [
                'client' => $clients['masar'],
                'slug' => 'masar-delivery-mobile-app',
                'name' => 'تطبيق مسار للتوصيل',
                'type' => 'mobile_app',
                'description' => 'تطبيق موبايل لإدارة الطلبات والتوصيل مع واجهة خاصة للسائقين ولوحة متابعة.',
                'logo' => $logos['masar-delivery-mobile-app']['path'],
                'price' => 120000,
                'cost' => 70000,
                'start_date' => '2026-01-20',
                'expected_delivery_date' => '2026-04-10',
                'actual_delivery_date' => null,
                'status' => 'in_progress',
                'notes' => 'المشروع متأخر عن التسليم المتوقع ويحتاج تسريع مرحلة التكامل مع الإشعارات.',
            ],
            'clinic-system' => [
                'client' => $clients['noor'],
                'slug' => 'clinic-booking-system',
                'name' => 'نظام حجز العيادات',
                'type' => 'system',
                'description' => 'نظام داخلي لإدارة مواعيد العيادات والأطباء وتقارير الحجوزات.',
                'logo' => $logos['clinic-booking-system']['path'],
                'price' => 45000,
                'cost' => 28000,
                'start_date' => '2026-01-05',
                'expected_delivery_date' => '2026-02-28',
                'actual_delivery_date' => '2026-03-02',
                'status' => 'delivered',
                'notes' => 'تم تسليم المشروع بنجاح مع تدريب الفريق الطبي على الاستخدام اليومي.',
            ],
        ];

        $projects = [];

        foreach ($projectSeeds as $key => $payload) {
            $financials = ProjectMetrics::financials($payload['price'], $payload['cost']);

            $projects[$key] = Project::query()->updateOrCreate(
                [
                    'client_id' => $payload['client']->id,
                    'slug' => $payload['slug'],
                ],
                [
                    'client_id' => $payload['client']->id,
                    'name' => $payload['name'],
                    'slug' => $payload['slug'],
                    'type' => $payload['type'],
                    'description' => $payload['description'],
                    'logo' => $payload['logo'],
                    'start_date' => $payload['start_date'],
                    'expected_delivery_date' => $payload['expected_delivery_date'],
                    'actual_delivery_date' => $payload['actual_delivery_date'],
                    'status' => $payload['status'],
                    'notes' => $payload['notes'],
                    ...$financials,
                ],
            );
        }

        return $projects;
    }

    private function seedStages(array $projects): array
    {
        $stageSeeds = [
            'noor-discovery' => [
                'project' => $projects['noor-platform'],
                'name' => 'تحليل المتطلبات',
                'description' => 'تجميع نطاق العمل وتوثيق قصص المستخدم وتحديد مسارات الرحلة.',
                'start_date' => '2026-03-01',
                'expected_end_date' => '2026-03-05',
                'actual_completion_date' => '2026-03-05',
                'status' => 'completed',
                'progress_percentage' => 100,
                'sort_order' => 1,
                'notes' => 'تم اعتماد مستند المتطلبات النهائي من العميل.',
            ],
            'noor-design' => [
                'project' => $projects['noor-platform'],
                'name' => 'تصميم الواجهة',
                'description' => 'بناء هوية الواجهة وتجهيز النماذج التفاعلية بالعربية.',
                'start_date' => '2026-03-06',
                'expected_end_date' => '2026-04-20',
                'actual_completion_date' => null,
                'status' => 'in_progress',
                'progress_percentage' => 70,
                'sort_order' => 2,
                'notes' => 'تم اعتماد الصفحة الرئيسية ولوحة التحكم، والمتبقي صفحات النماذج.',
            ],
            'noor-development' => [
                'project' => $projects['noor-platform'],
                'name' => 'التطوير والربط',
                'description' => 'تنفيذ الواجهات وربط الخدمات مع النظام الخلفي.',
                'start_date' => '2026-04-18',
                'expected_end_date' => '2026-05-10',
                'actual_completion_date' => null,
                'status' => 'not_started',
                'progress_percentage' => 10,
                'sort_order' => 3,
                'notes' => 'مجدولة بعد تثبيت النسخة النهائية من التصاميم.',
            ],
            'masar-ux' => [
                'project' => $projects['masar-app'],
                'name' => 'دراسة تجربة المستخدم',
                'description' => 'ورش عمل مع العميل لرسم تدفق الطلبات وتجربة المستخدم.',
                'start_date' => '2026-01-20',
                'expected_end_date' => '2026-02-05',
                'actual_completion_date' => '2026-02-07',
                'status' => 'completed',
                'progress_percentage' => 100,
                'sort_order' => 1,
                'notes' => 'تم تسليم خريطة الرحلات والشاشات الأساسية.',
            ],
            'masar-api' => [
                'project' => $projects['masar-app'],
                'name' => 'تطوير API',
                'description' => 'بناء واجهات الخدمات الخاصة بالطلبات والتتبع والإشعارات.',
                'start_date' => '2026-02-08',
                'expected_end_date' => '2026-03-20',
                'actual_completion_date' => null,
                'status' => 'in_progress',
                'progress_percentage' => 55,
                'sort_order' => 2,
                'notes' => 'تم الانتهاء من وحدات الطلبات والمتبقي تكامل التنبيهات.',
            ],
            'masar-mobile' => [
                'project' => $projects['masar-app'],
                'name' => 'تطوير تطبيقات الموبايل',
                'description' => 'تنفيذ تطبيق العميل وتطبيق السائق مع الربط الخلفي.',
                'start_date' => '2026-03-01',
                'expected_end_date' => '2026-04-05',
                'actual_completion_date' => null,
                'status' => 'delayed',
                'progress_percentage' => 35,
                'sort_order' => 3,
                'notes' => 'يوجد تأخير بسبب مراجعات الدفع والإشعارات الفورية.',
            ],
            'clinic-analysis' => [
                'project' => $projects['clinic-system'],
                'name' => 'تحليل العمليات الطبية',
                'description' => 'فهم دورة العمل داخل العيادة وتوثيق النماذج المطلوبة.',
                'start_date' => '2026-01-05',
                'expected_end_date' => '2026-01-12',
                'actual_completion_date' => '2026-01-11',
                'status' => 'completed',
                'progress_percentage' => 100,
                'sort_order' => 1,
                'notes' => 'اكتملت مقابلات المستخدمين واعتماد التقارير.',
            ],
            'clinic-implementation' => [
                'project' => $projects['clinic-system'],
                'name' => 'التنفيذ والتدريب',
                'description' => 'تنفيذ النظام وتشغيله وتدريب الفريق على إدارة المواعيد.',
                'start_date' => '2026-01-13',
                'expected_end_date' => '2026-02-28',
                'actual_completion_date' => '2026-03-02',
                'status' => 'completed',
                'progress_percentage' => 100,
                'sort_order' => 2,
                'notes' => 'تم التسليم مع جلسة تدريب ومسودة تشغيل داخلية.',
            ],
        ];

        $stages = [];

        foreach ($stageSeeds as $key => $payload) {
            $stages[$key] = ProjectStage::query()->updateOrCreate(
                [
                    'project_id' => $payload['project']->id,
                    'name' => $payload['name'],
                ],
                [
                    'project_id' => $payload['project']->id,
                    'description' => $payload['description'],
                    'start_date' => $payload['start_date'],
                    'expected_end_date' => $payload['expected_end_date'],
                    'actual_completion_date' => $payload['actual_completion_date'],
                    'status' => $payload['status'],
                    'progress_percentage' => $payload['progress_percentage'],
                    'sort_order' => $payload['sort_order'],
                    'notes' => $payload['notes'],
                ],
            );
        }

        return $stages;
    }

    private function seedAttachments(array $projects, User $admin): void
    {
        $attachments = [
            [
                'project' => $projects['noor-platform'],
                'title' => 'عقد المشروع',
                'file' => $this->storePublicFile(
                    'projects/attachments/noor-contract.txt',
                    "عقد مشروع منصة النور للخدمات\nيشمل بناء الموقع ولوحة الإدارة والبوابة العربية للعملاء.\n",
                ),
                'file_name' => 'noor-contract.txt',
                'file_type' => 'text/plain',
                'category' => 'contract',
                'notes' => 'نسخة تجريبية مختصرة من عقد تنفيذ المشروع.',
            ],
            [
                'project' => $projects['noor-platform'],
                'title' => 'تصميم الهوية الأولي',
                'file' => $this->storePublicFile(
                    'projects/attachments/noor-wireframe.svg',
                    $this->logoSvg('واجهة أولية', '#155e75', '#0891b2'),
                ),
                'file_name' => 'noor-wireframe.svg',
                'file_type' => 'image/svg+xml',
                'category' => 'design',
                'notes' => 'تصميم أولي للشاشة الرئيسية ولوحة التحكم.',
            ],
            [
                'project' => $projects['masar-app'],
                'title' => 'ملف متطلبات العميل',
                'file' => $this->storePublicFile(
                    'projects/attachments/masar-requirements.txt',
                    "متطلبات تطبيق مسار\n1- تسجيل العميل\n2- تتبع السائق\n3- إشعارات الطلبات\n",
                ),
                'file_name' => 'masar-requirements.txt',
                'file_type' => 'text/plain',
                'category' => 'client_files',
                'notes' => 'ملف تجميعي لملاحظات العميل والمتطلبات الأساسية.',
            ],
            [
                'project' => $projects['clinic-system'],
                'title' => 'ملفات التسليم',
                'file' => $this->storePublicFile(
                    'projects/attachments/clinic-delivery.txt',
                    "ملفات التسليم\n- دليل المستخدم\n- بيانات التشغيل الأولية\n- تقرير التدريب\n",
                ),
                'file_name' => 'clinic-delivery.txt',
                'file_type' => 'text/plain',
                'category' => 'delivery',
                'notes' => 'ملف يصف الحزمة النهائية التي تم تسليمها للعميل.',
            ],
        ];

        foreach ($attachments as $attachment) {
            ProjectAttachment::query()->updateOrCreate(
                [
                    'project_id' => $attachment['project']->id,
                    'title' => $attachment['title'],
                ],
                [
                    'project_id' => $attachment['project']->id,
                    'title' => $attachment['title'],
                    'file_name' => $attachment['file_name'],
                    'file_path' => $attachment['file']['path'],
                    'file_type' => $attachment['file_type'],
                    'file_size' => $attachment['file']['size'],
                    'category' => $attachment['category'],
                    'notes' => $attachment['notes'],
                    'uploaded_by' => $admin->id,
                ],
            );
        }
    }

    private function seedPayments(array $projects, array $stages): array
    {
        $paymentSeeds = [
            'noor-advance' => [
                'project' => $projects['noor-platform'],
                'stage' => null,
                'title' => 'دفعة مقدمة',
                'payment_type' => 'advance',
                'amount' => 22500,
                'percentage' => 30,
                'due_date' => '2026-03-01',
                'paid_date' => '2026-03-01',
                'paid_amount' => 22500,
                'status' => 'paid',
                'notes' => 'تم تحصيلها على دفعتين عند توقيع العقد.',
            ],
            'noor-design' => [
                'project' => $projects['noor-platform'],
                'stage' => $stages['noor-design'],
                'title' => 'دفعة مرحلة التصميم',
                'payment_type' => 'milestone',
                'amount' => 15000,
                'percentage' => 20,
                'due_date' => '2026-04-10',
                'paid_date' => '2026-04-12',
                'paid_amount' => 10000,
                'status' => 'partially_paid',
                'notes' => 'تم تحصيل جزء من الدفعة وبقي مبلغ مستحق بعد الاعتماد النهائي.',
            ],
            'noor-final' => [
                'project' => $projects['noor-platform'],
                'stage' => $stages['noor-development'],
                'title' => 'دفعة التسليم النهائي',
                'payment_type' => 'final',
                'amount' => 37500,
                'percentage' => 50,
                'due_date' => '2026-05-15',
                'paid_date' => null,
                'paid_amount' => 0,
                'status' => 'not_due',
                'notes' => 'مربوطة بإقفال التطوير والاختبارات النهائية.',
            ],
            'masar-advance' => [
                'project' => $projects['masar-app'],
                'stage' => null,
                'title' => 'دفعة بدء المشروع',
                'payment_type' => 'advance',
                'amount' => 30000,
                'percentage' => 25,
                'due_date' => '2026-01-20',
                'paid_date' => '2026-01-20',
                'paid_amount' => 30000,
                'status' => 'paid',
                'notes' => 'تم تحصيلها كاملة مع اعتماد العرض الفني.',
            ],
            'masar-milestone' => [
                'project' => $projects['masar-app'],
                'stage' => $stages['masar-api'],
                'title' => 'دفعة برمجة الخدمات',
                'payment_type' => 'milestone',
                'amount' => 30000,
                'percentage' => 25,
                'due_date' => '2026-04-05',
                'paid_date' => null,
                'paid_amount' => 0,
                'status' => 'overdue',
                'notes' => 'أصبحت متأخرة لعدم اكتمال اعتماد المرحلة من العميل.',
            ],
            'masar-final' => [
                'project' => $projects['masar-app'],
                'stage' => $stages['masar-mobile'],
                'title' => 'دفعة الإطلاق',
                'payment_type' => 'final',
                'amount' => 60000,
                'percentage' => 50,
                'due_date' => '2026-05-10',
                'paid_date' => null,
                'paid_amount' => 0,
                'status' => 'not_due',
                'notes' => 'تستحق قبل رفع النسخة النهائية على المتاجر.',
            ],
            'clinic-advance' => [
                'project' => $projects['clinic-system'],
                'stage' => null,
                'title' => 'دفعة التنفيذ',
                'payment_type' => 'advance',
                'amount' => 22500,
                'percentage' => 50,
                'due_date' => '2026-01-05',
                'paid_date' => '2026-01-05',
                'paid_amount' => 22500,
                'status' => 'paid',
                'notes' => 'تم تحصيلها مع بدء التنفيذ.',
            ],
            'clinic-final' => [
                'project' => $projects['clinic-system'],
                'stage' => $stages['clinic-implementation'],
                'title' => 'دفعة التسليم',
                'payment_type' => 'final',
                'amount' => 22500,
                'percentage' => 50,
                'due_date' => '2026-03-02',
                'paid_date' => '2026-03-02',
                'paid_amount' => 22500,
                'status' => 'paid',
                'notes' => 'تم تحصيلها مع التسليم والتدريب.',
            ],
        ];

        $payments = [];

        foreach ($paymentSeeds as $key => $payload) {
            $remainingAmount = round(max($payload['amount'] - $payload['paid_amount'], 0), 2);

            $payments[$key] = ProjectPayment::query()->updateOrCreate(
                [
                    'project_id' => $payload['project']->id,
                    'title' => $payload['title'],
                ],
                [
                    'project_id' => $payload['project']->id,
                    'project_stage_id' => $payload['stage']?->id,
                    'payment_type' => $payload['payment_type'],
                    'amount' => $payload['amount'],
                    'percentage' => $payload['percentage'],
                    'due_date' => $payload['due_date'],
                    'paid_date' => $payload['paid_date'],
                    'paid_amount' => $payload['paid_amount'],
                    'remaining_amount' => $remainingAmount,
                    'status' => $payload['status'],
                    'notes' => $payload['notes'],
                ],
            );
        }

        return $payments;
    }

    private function seedReceipts(array $payments, User $staff): void
    {
        $receipts = [
            [
                'payment' => $payments['noor-advance'],
                'receipt_number' => 'REC-ERP-001',
                'receipt_date' => '2026-03-01',
                'amount_received' => 15000,
                'payment_method' => 'cash',
                'notes' => 'الدفعة الأولى من مقدم المشروع.',
            ],
            [
                'payment' => $payments['noor-advance'],
                'receipt_number' => 'REC-ERP-002',
                'receipt_date' => '2026-03-03',
                'amount_received' => 7500,
                'payment_method' => 'bank_transfer',
                'notes' => 'استكمال الدفعة المقدمة بتحويل بنكي.',
            ],
            [
                'payment' => $payments['noor-design'],
                'receipt_number' => 'REC-ERP-003',
                'receipt_date' => '2026-04-12',
                'amount_received' => 10000,
                'payment_method' => 'bank_transfer',
                'notes' => 'تحصيل جزئي بعد اعتماد شاشات الواجهة.',
            ],
            [
                'payment' => $payments['masar-advance'],
                'receipt_number' => 'REC-ERP-004',
                'receipt_date' => '2026-01-20',
                'amount_received' => 30000,
                'payment_method' => 'card',
                'notes' => 'سداد كامل لدفعة البداية عبر البطاقة.',
            ],
            [
                'payment' => $payments['clinic-advance'],
                'receipt_number' => 'REC-ERP-005',
                'receipt_date' => '2026-01-05',
                'amount_received' => 22500,
                'payment_method' => 'cash',
                'notes' => 'تم استلام دفعة التنفيذ من العيادة.',
            ],
            [
                'payment' => $payments['clinic-final'],
                'receipt_number' => 'REC-ERP-006',
                'receipt_date' => '2026-03-02',
                'amount_received' => 22500,
                'payment_method' => 'bank_transfer',
                'notes' => 'إيصال تحصيل دفعة التسليم النهائي.',
            ],
        ];

        foreach ($receipts as $receipt) {
            PaymentReceipt::query()->updateOrCreate(
                ['receipt_number' => $receipt['receipt_number']],
                [
                    'project_payment_id' => $receipt['payment']->id,
                    'project_id' => $receipt['payment']->project_id,
                    'client_id' => $receipt['payment']->project->client_id,
                    'receipt_date' => $receipt['receipt_date'],
                    'amount_received' => $receipt['amount_received'],
                    'payment_method' => $receipt['payment_method'],
                    'received_by' => $staff->name,
                    'notes' => $receipt['notes'],
                ],
            );
        }
    }

    private function seedQuotations(array $clients, array $projects): void
    {
        $quotationSeeds = [
            [
                'lookup' => ['quotation_number' => 'QUO-202604-001'],
                'client' => $clients['noor'],
                'project' => $projects['noor-platform'],
                'issue_date' => '2026-02-20',
                'valid_until' => '2026-03-05',
                'discount' => 5000,
                'tax' => 3750,
                'status' => 'accepted',
                'notes' => 'يشمل تنفيذ المنصة والبوابة العامة ولوحة إدارة داخلية.',
                'terms' => "1- مدة التنفيذ 10 أسابيع.\n2- التسليم على بيئة الاختبار أولًا.\n3- الدعم الفني لمدة 30 يومًا بعد الإطلاق.",
                'execution_period' => '10 أسابيع',
                'payment_terms' => '30% مقدمة، 20% بعد اعتماد التصميم، 50% عند التسليم.',
                'items' => [
                    ['item_name' => 'تحليل وتجربة المستخدم', 'description' => 'تحليل المتطلبات وتجهيز تدفق الاستخدام.', 'quantity' => 1, 'unit_price' => 12000],
                    ['item_name' => 'تصميم الواجهة العربية', 'description' => 'تصميم صفحات الموقع ولوحة التحكم.', 'quantity' => 1, 'unit_price' => 18000],
                    ['item_name' => 'تطوير المنصة والربط', 'description' => 'تنفيذ الواجهات والربط مع النظام الخلفي.', 'quantity' => 1, 'unit_price' => 45000],
                ],
            ],
            [
                'lookup' => ['quotation_number' => 'QUO-202604-002'],
                'client' => $clients['masar'],
                'project' => $projects['masar-app'],
                'issue_date' => '2026-03-10',
                'valid_until' => '2026-04-25',
                'discount' => 0,
                'tax' => 6000,
                'status' => 'sent',
                'notes' => 'العرض يغطي تطبيق العميل وتطبيق السائق ولوحة الإدارة.',
                'terms' => "1- التطوير على مرحلتين.\n2- النشر على متجرين.\n3- يشمل لوحة تشغيل وتقارير أساسية.",
                'execution_period' => '14 أسبوعًا',
                'payment_terms' => '25% مقدمة، 25% بعد اكتمال الخدمات، 50% قبل الإطلاق.',
                'items' => [
                    ['item_name' => 'تحليل المنتج', 'description' => 'دراسة السوق ورحلات المستخدم.', 'quantity' => 1, 'unit_price' => 15000],
                    ['item_name' => 'تطوير API', 'description' => 'خدمات الطلبات والتتبع والإشعارات.', 'quantity' => 1, 'unit_price' => 35000],
                    ['item_name' => 'تطبيقات الموبايل', 'description' => 'تطبيق للعميل وآخر للسائق.', 'quantity' => 1, 'unit_price' => 70000],
                ],
            ],
        ];

        foreach ($quotationSeeds as $seed) {
            $items = DocumentTotals::normalizeItems($seed['items']);
            $totals = DocumentTotals::totals($items, (float) $seed['discount'], (float) $seed['tax']);

            $quotation = Quotation::query()->updateOrCreate(
                $seed['lookup'],
                [
                    'client_id' => $seed['client']->id,
                    'project_id' => $seed['project']->id,
                    'issue_date' => $seed['issue_date'],
                    'valid_until' => $seed['valid_until'],
                    'discount' => $seed['discount'],
                    'tax' => $seed['tax'],
                    'status' => $seed['status'],
                    'notes' => $seed['notes'],
                    'terms' => $seed['terms'],
                    'execution_period' => $seed['execution_period'],
                    'payment_terms' => $seed['payment_terms'],
                    ...$totals,
                ],
            );

            $this->syncLineItems($quotation->items(), $items);
        }
    }

    private function seedInvoices(array $clients, array $projects): void
    {
        $invoiceSeeds = [
            [
                'lookup' => ['invoice_number' => 'INV-202604-001'],
                'client' => $clients['noor'],
                'project' => $projects['noor-platform'],
                'issue_date' => '2026-03-01',
                'due_date' => '2026-04-01',
                'discount' => 0,
                'tax' => 0,
                'paid_amount' => 22500,
                'status' => 'partially_paid',
                'notes' => 'فاتورة المرحلة الأولى الخاصة ببدء التنفيذ والتصميم.',
                'items' => [
                    ['item_name' => 'إعداد المشروع', 'description' => 'تهيئة بيئة العمل وتحليل المتطلبات.', 'quantity' => 1, 'unit_price' => 10000],
                    ['item_name' => 'تصميم واجهة أولي', 'description' => 'تسليم النماذج الأولية واعتمادها.', 'quantity' => 1, 'unit_price' => 20000],
                ],
            ],
            [
                'lookup' => ['invoice_number' => 'INV-202604-002'],
                'client' => $clients['masar'],
                'project' => $projects['masar-app'],
                'issue_date' => '2026-03-20',
                'due_date' => '2026-04-10',
                'discount' => 0,
                'tax' => 0,
                'paid_amount' => 0,
                'status' => 'overdue',
                'notes' => 'فاتورة مرتبطة بمرحلة تطوير الخدمات الخلفية.',
                'items' => [
                    ['item_name' => 'مرحلة API', 'description' => 'تنفيذ الخدمات الخلفية وربط الإشعارات.', 'quantity' => 1, 'unit_price' => 30000],
                ],
            ],
            [
                'lookup' => ['invoice_number' => 'INV-202603-003'],
                'client' => $clients['noor'],
                'project' => $projects['clinic-system'],
                'issue_date' => '2026-03-02',
                'due_date' => '2026-03-10',
                'discount' => 0,
                'tax' => 0,
                'paid_amount' => 45000,
                'status' => 'paid',
                'notes' => 'فاتورة ختامية لمشروع نظام حجز العيادات.',
                'items' => [
                    ['item_name' => 'تنفيذ النظام', 'description' => 'تطوير النظام وربطه بإدارة المواعيد.', 'quantity' => 1, 'unit_price' => 30000],
                    ['item_name' => 'التدريب والتشغيل', 'description' => 'جلسات تشغيل وتدريب وتسليم.', 'quantity' => 1, 'unit_price' => 15000],
                ],
            ],
        ];

        foreach ($invoiceSeeds as $seed) {
            $items = DocumentTotals::normalizeItems($seed['items']);
            $totals = DocumentTotals::totals($items, (float) $seed['discount'], (float) $seed['tax']);
            $paidAmount = min((float) $seed['paid_amount'], $totals['total']);

            $invoice = Invoice::query()->updateOrCreate(
                $seed['lookup'],
                [
                    'client_id' => $seed['client']->id,
                    'project_id' => $seed['project']->id,
                    'issue_date' => $seed['issue_date'],
                    'due_date' => $seed['due_date'],
                    'discount' => $seed['discount'],
                    'tax' => $seed['tax'],
                    'paid_amount' => $paidAmount,
                    'due_amount' => DocumentTotals::dueAmount($totals['total'], $paidAmount),
                    'status' => DocumentTotals::invoiceStatus(
                        $totals['total'],
                        $paidAmount,
                        $seed['due_date'],
                        $seed['status'],
                    ),
                    'notes' => $seed['notes'],
                    ...$totals,
                ],
            );

            $this->syncLineItems($invoice->items(), $items);
        }
    }

    private function syncLineItems(HasMany $relation, array $items): void
    {
        $relation->delete();
        $relation->createMany($items);
    }

    private function upsertUser(array $lookup, array $attributes): User
    {
        $user = User::query()->firstOrNew($lookup);
        $user->fill($attributes + $lookup);
        $user->email_verified_at ??= now();
        $user->save();

        return $user;
    }

    private function storePublicFile(string $path, string $contents): array
    {
        PublicAssetStorage::put($path, $contents);

        return [
            'path' => $path,
            'size' => (int) Storage::disk('public')->size($path),
        ];
    }

    private function logoSvg(string $title, string $primary, string $secondary): string
    {
        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 180" role="img" aria-labelledby="title">
    <title>{$title}</title>
    <defs>
        <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="{$primary}" />
            <stop offset="100%" stop-color="{$secondary}" />
        </linearGradient>
    </defs>
    <rect width="420" height="180" rx="28" fill="url(#gradient)" />
    <circle cx="88" cy="90" r="40" fill="rgba(255,255,255,0.18)" />
    <path d="M72 94l18 18 34-40" fill="none" stroke="#fff" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" />
    <text x="220" y="86" fill="#ffffff" font-size="28" font-weight="700" text-anchor="middle" font-family="Tahoma, Arial, sans-serif">{$title}</text>
    <text x="220" y="118" fill="rgba(255,255,255,0.82)" font-size="15" text-anchor="middle" font-family="Tahoma, Arial, sans-serif">ERP Demo Asset</text>
</svg>
SVG;
    }
}
