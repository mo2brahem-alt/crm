<?php

namespace Database\Seeders;

use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use App\Support\DocumentTotals;
use App\Support\FinancialMetrics;
use App\Support\PublicAssetStorage;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ChangeRequestDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@erp.local')->first();

        if (! $admin) {
            return;
        }

        $openProject = Project::query()->where('slug', 'alnoor-services-platform')->first();
        $closedProject = Project::query()->where('slug', 'clinic-booking-system')->first();

        if (! $openProject || ! $closedProject) {
            return;
        }

        $closedProject->update(['status' => 'closed']);

        $openBaseQuotation = Quotation::query()->where('quotation_number', 'QUO-202604-001')->first();
        $openBaseInvoice = Invoice::query()->where('invoice_number', 'INV-202604-001')->first();
        $closedBaseInvoice = Invoice::query()->where('invoice_number', 'INV-202603-003')->first();

        $openBaseClaim = $this->upsertClaim(
            ['claim_number' => 'CLM-20260418-001'],
            [
                'client_id' => $openProject->client_id,
                'project_id' => $openProject->id,
                'change_request_id' => null,
                'parent_claim_id' => null,
                'title' => 'مطالبة المشروع الأساسية - منصة النور',
                'issue_date' => '2026-04-18',
                'due_date' => '2026-04-25',
                'discount' => 0,
                'tax' => 0,
                'status' => 'sent',
                'notes' => 'مطالبة أساسية للمشروع قبل طلبات التغيير.',
            ],
            [
                ['item_name' => 'مرحلة التحليل والتصميم', 'description' => 'أعمال التحليل والتصميم المعتمدة', 'quantity' => 1, 'unit_price' => 20000],
            ],
        );

        $closedBaseQuotation = Quotation::query()->updateOrCreate(
            ['quotation_number' => 'QUO-202603-900'],
            [
                'client_id' => $closedProject->client_id,
                'project_id' => $closedProject->id,
                'change_request_id' => null,
                'parent_quotation_id' => null,
                'issue_date' => '2026-02-15',
                'valid_until' => '2026-03-01',
                'status' => 'accepted',
                'notes' => 'عرض السعر الأساسي لمشروع نظام حجز العيادات.',
                'terms' => 'يشمل التنفيذ والتدريب والتسليم.',
                'execution_period' => '6 أسابيع',
                'payment_terms' => '50% عند البدء و50% عند التسليم',
                ...DocumentTotals::totals(
                    DocumentTotals::normalizeItems([
                        ['item_name' => 'تنفيذ النظام', 'description' => 'تطوير النظام الأساسي', 'quantity' => 1, 'unit_price' => 30000],
                        ['item_name' => 'التدريب', 'description' => 'جلسات التشغيل والتدريب', 'quantity' => 1, 'unit_price' => 15000],
                    ]),
                ),
            ],
        );
        $this->syncLineItems($closedBaseQuotation->items(), DocumentTotals::normalizeItems([
            ['item_name' => 'تنفيذ النظام', 'description' => 'تطوير النظام الأساسي', 'quantity' => 1, 'unit_price' => 30000],
            ['item_name' => 'التدريب', 'description' => 'جلسات التشغيل والتدريب', 'quantity' => 1, 'unit_price' => 15000],
        ]));

        $closedBaseClaim = $this->upsertClaim(
            ['claim_number' => 'CLM-20260418-002'],
            [
                'client_id' => $closedProject->client_id,
                'project_id' => $closedProject->id,
                'change_request_id' => null,
                'parent_claim_id' => null,
                'title' => 'مطالبة المشروع الأساسية - نظام العيادات',
                'issue_date' => '2026-03-02',
                'due_date' => '2026-03-10',
                'discount' => 0,
                'tax' => 0,
                'status' => 'settled',
                'notes' => 'مطالبة أساسية تمت تسويتها عند إغلاق المشروع.',
            ],
            [
                ['item_name' => 'المشروع الأساسي', 'description' => 'تنفيذ وتسليم النظام', 'quantity' => 1, 'unit_price' => 45000],
            ],
        );

        $openChangeRequest = $this->upsertChangeRequest(
            [
                'cr_number' => 'CR-20260418-001',
            ],
            [
                'project_id' => $openProject->id,
                'title' => 'إضافة بوابة طلبات خاصة بالموردين',
                'description' => 'طلب جديد أثناء التنفيذ لإضافة بوابة مخصصة للموردين مع صلاحيات مستقلة وحسابات متابعة الطلبات.',
                'request_type' => 'feature_addition',
                'requested_by' => 'client',
                'request_date' => '2026-04-18',
                'project_status_at_creation' => 'in_progress',
                'execution_context' => 'during_execution',
                'estimated_delivery_date' => '2026-05-01',
                'actual_delivery_date' => null,
                'status' => 'approved',
                'notes' => 'تم اعتماد التسعير أثناء التنفيذ دون دمج القيمة في سعر المشروع الأصلي.',
                ...FinancialMetrics::fromSellingPrice(18000, 9000),
                'approved_at' => now(),
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ],
            'change-requests/attachments/cr-noor-suppliers.txt',
            "مرفق توضيحي لطلب التغيير CR-20260418-001\nيشمل صلاحيات الموردين ولوحة متابعة مستقلة.\n",
            $admin->id,
        );

        $closedChangeRequest = $this->upsertChangeRequest(
            [
                'cr_number' => 'CR-20260418-002',
            ],
            [
                'project_id' => $closedProject->id,
                'title' => 'إضافة تقارير لاحقة بعد الإغلاق',
                'description' => 'طلب لاحق بعد إغلاق المشروع لإضافة تقارير تشغيلية وإحصاءات شهرية دون إعادة فتح المشروع الأصلي تلقائيًا.',
                'request_type' => 'post_delivery_development',
                'requested_by' => 'management',
                'request_date' => '2026-04-18',
                'project_status_at_creation' => 'closed',
                'execution_context' => 'after_closure',
                'estimated_delivery_date' => '2026-04-28',
                'actual_delivery_date' => null,
                'status' => 'invoiced',
                'notes' => 'سُجل كمسار لاحق مستقل بعد الإغلاق.',
                ...FinancialMetrics::fromSellingPrice(12000, 5000),
                'approved_at' => now(),
                'created_by' => $admin->id,
                'updated_by' => $admin->id,
            ],
            'change-requests/attachments/cr-clinic-reports.txt',
            "مرفق توضيحي لطلب التغيير CR-20260418-002\nيشمل تقارير متابعة شهرية بعد إغلاق المشروع.\n",
            $admin->id,
        );

        $this->upsertQuotationWithItems(
            ['quotation_number' => 'QUO-CR-20260418-001'],
            [
                'client_id' => $openProject->client_id,
                'project_id' => $openProject->id,
                'change_request_id' => $openChangeRequest->id,
                'parent_quotation_id' => $openBaseQuotation?->id,
                'issue_date' => '2026-04-18',
                'valid_until' => '2026-04-25',
                'status' => 'accepted',
                'notes' => 'عرض سعر مستقل لطلب التغيير أثناء التنفيذ.',
                'terms' => 'يُنفذ دون التأثير على تسعير المشروع الأصلي.',
                'execution_period' => '10 أيام',
                'payment_terms' => '50% عند الاعتماد و50% عند التسليم',
            ],
            [
                ['item_name' => 'بوابة الموردين', 'description' => 'تطوير صفحات ومتابعة طلبات الموردين', 'quantity' => 1, 'unit_price' => 12000],
                ['item_name' => 'صلاحيات مستقلة', 'description' => 'إدارة أدوار الموردين', 'quantity' => 1, 'unit_price' => 6000],
            ],
        );

        $this->upsertQuotationWithItems(
            ['quotation_number' => 'QUO-CR-20260418-002'],
            [
                'client_id' => $closedProject->client_id,
                'project_id' => $closedProject->id,
                'change_request_id' => $closedChangeRequest->id,
                'parent_quotation_id' => $closedBaseQuotation->id,
                'issue_date' => '2026-04-18',
                'valid_until' => '2026-04-24',
                'status' => 'accepted',
                'notes' => 'عرض سعر مستقل لطلب تغيير بعد إغلاق المشروع.',
                'terms' => 'يبقى المشروع الأصلي مغلقًا ويعمل الطلب الجديد بمسار مستقل.',
                'execution_period' => '7 أيام',
                'payment_terms' => '100% قبل التسليم',
            ],
            [
                ['item_name' => 'تقارير تشغيلية', 'description' => 'تقارير شهرية وإحصاءات محدثة', 'quantity' => 1, 'unit_price' => 8000],
                ['item_name' => 'لوحة متابعة لاحقة', 'description' => 'واجهة تقارير بعد الإغلاق', 'quantity' => 1, 'unit_price' => 4000],
            ],
        );

        $this->upsertClaim(
            ['claim_number' => 'CLM-CR-20260418-001'],
            [
                'client_id' => $openProject->client_id,
                'project_id' => $openProject->id,
                'change_request_id' => $openChangeRequest->id,
                'parent_claim_id' => $openBaseClaim->id,
                'title' => 'مطالبة طلب تغيير - بوابة الموردين',
                'issue_date' => '2026-04-18',
                'due_date' => '2026-04-25',
                'discount' => 0,
                'tax' => 0,
                'status' => 'sent',
                'notes' => 'مطالبة مستقلة مرتبطة بالمطالبة الأساسية للمشروع.',
            ],
            [
                ['item_name' => 'مرحلة طلب التغيير', 'description' => 'تنفيذ بوابة الموردين', 'quantity' => 1, 'unit_price' => 18000],
            ],
        );

        $this->upsertClaim(
            ['claim_number' => 'CLM-CR-20260418-002'],
            [
                'client_id' => $closedProject->client_id,
                'project_id' => $closedProject->id,
                'change_request_id' => $closedChangeRequest->id,
                'parent_claim_id' => $closedBaseClaim->id,
                'title' => 'مطالبة طلب تغيير - تقارير لاحقة',
                'issue_date' => '2026-04-18',
                'due_date' => '2026-04-24',
                'discount' => 0,
                'tax' => 0,
                'status' => 'approved',
                'notes' => 'مطالبة مستقلة بعد إغلاق المشروع مع رابط للمطالبة الأساسية.',
            ],
            [
                ['item_name' => 'تقارير لاحقة', 'description' => 'تطوير التقارير بعد الإغلاق', 'quantity' => 1, 'unit_price' => 12000],
            ],
        );

        $this->upsertInvoiceWithItems(
            ['invoice_number' => 'INV-CR-20260418-001'],
            [
                'client_id' => $openProject->client_id,
                'project_id' => $openProject->id,
                'change_request_id' => $openChangeRequest->id,
                'parent_invoice_id' => $openBaseInvoice?->id,
                'issue_date' => '2026-04-18',
                'due_date' => '2026-04-26',
                'paid_amount' => 0,
                'status' => 'unpaid',
                'notes' => 'فاتورة مستقلة مرتبطة بالفاتورة الأساسية للمشروع.',
            ],
            [
                ['item_name' => 'طلب تغيير الموردين', 'description' => 'فاتورة مستقلة للتوسعة الجديدة', 'quantity' => 1, 'unit_price' => 18000],
            ],
        );

        $this->upsertInvoiceWithItems(
            ['invoice_number' => 'INV-CR-20260418-002'],
            [
                'client_id' => $closedProject->client_id,
                'project_id' => $closedProject->id,
                'change_request_id' => $closedChangeRequest->id,
                'parent_invoice_id' => $closedBaseInvoice?->id,
                'issue_date' => '2026-04-18',
                'due_date' => '2026-04-24',
                'paid_amount' => 12000,
                'status' => 'paid',
                'notes' => 'فاتورة مستقلة بعد الإغلاق مرتبطة بالفاتورة الأساسية للمشروع.',
            ],
            [
                ['item_name' => 'تقارير لاحقة بعد الإغلاق', 'description' => 'فاتورة مستقلة للمسار اللاحق', 'quantity' => 1, 'unit_price' => 12000],
            ],
        );
    }

    private function upsertChangeRequest(array $lookup, array $payload, string $attachmentPath, string $attachmentContents, int $userId): ChangeRequest
    {
        $changeRequest = ChangeRequest::query()->updateOrCreate($lookup, $payload);

        PublicAssetStorage::put($attachmentPath, $attachmentContents);

        $changeRequest->attachments()->updateOrCreate(
            ['file_path' => $attachmentPath],
            [
                'title' => pathinfo($attachmentPath, PATHINFO_FILENAME),
                'file_name' => basename($attachmentPath),
                'file_type' => 'text/plain',
                'file_size' => (int) Storage::disk('public')->size($attachmentPath),
                'category' => 'request',
                'uploaded_by' => $userId,
            ],
        );

        return $changeRequest;
    }

    private function upsertQuotationWithItems(array $lookup, array $payload, array $items): Quotation
    {
        $normalizedItems = DocumentTotals::normalizeItems($items);
        $totals = DocumentTotals::totals($normalizedItems);

        $quotation = Quotation::query()->updateOrCreate($lookup, [
            ...$payload,
            ...$totals,
        ]);

        $this->syncLineItems($quotation->items(), $normalizedItems);

        return $quotation;
    }

    private function upsertInvoiceWithItems(array $lookup, array $payload, array $items): Invoice
    {
        $normalizedItems = DocumentTotals::normalizeItems($items);
        $totals = DocumentTotals::totals($normalizedItems);
        $paidAmount = min((float) ($payload['paid_amount'] ?? 0), $totals['total']);

        $invoice = Invoice::query()->updateOrCreate($lookup, [
            ...$payload,
            ...$totals,
            'paid_amount' => $paidAmount,
            'due_amount' => DocumentTotals::dueAmount($totals['total'], $paidAmount),
            'status' => DocumentTotals::invoiceStatus(
                $totals['total'],
                $paidAmount,
                $payload['due_date'] ?? null,
                $payload['status'] ?? null,
            ),
        ]);

        $this->syncLineItems($invoice->items(), $normalizedItems);

        return $invoice;
    }

    private function upsertClaim(array $lookup, array $payload, array $items): Claim
    {
        $normalizedItems = DocumentTotals::normalizeItems($items);
        $totals = DocumentTotals::totals($normalizedItems, (float) ($payload['discount'] ?? 0), (float) ($payload['tax'] ?? 0));

        $claim = Claim::query()->updateOrCreate($lookup, [
            ...$payload,
            ...$totals,
        ]);

        $this->syncLineItems($claim->items(), $normalizedItems);

        return $claim;
    }

    private function syncLineItems(HasMany $relation, array $items): void
    {
        $relation->delete();
        $relation->createMany($items);
    }
}
