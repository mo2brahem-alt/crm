<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate, formatFileSize, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    BanknoteArrowDown,
    FolderOpenDot,
    ImagePlus,
    Layers3,
    Printer,
    ReceiptText,
    TrendingUp,
    WalletCards,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    project: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const isClientPortal = computed(() => page.props.auth?.user?.role === 'client');
const formatProjectCurrency = (value) => formatCurrency(value, props.project.currency || 'EGP');

const projectStatusTone = {
    draft: 'slate',
    new: 'sky',
    in_progress: 'teal',
    on_hold: 'amber',
    completed: 'emerald',
    delivered: 'emerald',
    closed: 'slate',
    cancelled: 'rose',
};

const stageStatusTone = {
    not_started: 'slate',
    in_progress: 'teal',
    completed: 'emerald',
    delayed: 'amber',
    cancelled: 'rose',
};

const paymentStatusTone = {
    not_due: 'slate',
    due: 'sky',
    partially_paid: 'amber',
    paid: 'emerald',
    overdue: 'rose',
    cancelled: 'slate',
};

const claimStatusTone = {
    draft: 'slate',
    due: 'sky',
    partially_paid: 'amber',
    paid: 'emerald',
    overdue: 'rose',
    cancelled: 'slate',
};

const invoiceStatusTone = {
    draft: 'slate',
    issued: 'sky',
    partially_paid: 'amber',
    paid: 'emerald',
    overdue: 'rose',
    cancelled: 'slate',
};

const deleteStage = (stage) => {
    if (!window.confirm(`هل تريد حذف المرحلة ${stage.name}؟`)) {
        return;
    }

    router.delete(route('project-stages.destroy', stage.id), {
        preserveScroll: true,
    });
};

const deleteAttachment = (attachment) => {
    if (!window.confirm(`هل تريد حذف المرفق ${attachment.title}؟`)) {
        return;
    }

    router.delete(route('project-attachments.destroy', attachment.id), {
        preserveScroll: true,
    });
};

const deleteStudyFile = (studyFile) => {
    if (!window.confirm(`هل تريد حذف ملف الدراسة ${studyFile.title}؟`)) {
        return;
    }

    router.delete(route('project-study-files.destroy', studyFile.id), {
        preserveScroll: true,
    });
};

const deletePayment = (payment) => {
    if (!window.confirm(`هل تريد حذف الدفعة ${payment.title}؟`)) {
        return;
    }

    router.delete(route('project-payments.destroy', payment.id), {
        preserveScroll: true,
    });
};

const deleteReceipt = (receipt) => {
    if (!window.confirm(`هل تريد حذف الإيصال ${receipt.receipt_number}؟`)) {
        return;
    }

    router.delete(route('payment-receipts.destroy', receipt.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="project.name" />

    <div class="space-y-8">
        <PageHeader eyebrow="المشاريع" :title="project.name" :description="project.description || 'راجع من هذه الصفحة بيانات المشروع والمراحل والدفعات والمستندات المرتبطة به.'">
            <template #actions>
                <template v-if="canManage">
                    <Link :href="route('projects.edit', project.id)" class="app-button-secondary">تعديل المشروع</Link>
                    <Link :href="route('change-requests.create', { project_id: project.id })" class="app-button-secondary">إضافة CR</Link>
                    <Link :href="route('projects.stages.create', project.id)" class="app-button">إضافة مرحلة</Link>
                    <Link :href="route('projects.study-files.create', project.id)" class="app-button-secondary">رفع ملف دراسة</Link>
                    <Link :href="route('projects.attachments.create', project.id)" class="app-button-secondary">رفع مرفق</Link>
                    <Link :href="route('projects.payments.create', project.id)" class="app-button">إضافة دفعة</Link>
                </template>
                <template v-else>
                    <Link :href="route('change-requests.create', { project_id: project.id })" class="app-button">إرسال مهمة / طلب تعديل</Link>
                </template>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <StatCard v-if="canManage" label="قيمة المشروع" :value="formatProjectCurrency(project.price)" hint="السعر المتفق عليه مع العميل." tone="slate">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="canManage" label="التكلفة" :value="formatProjectCurrency(project.cost)" hint="إجمالي التكلفة التقديرية أو الفعلية." tone="amber">
                <template #icon><FolderOpenDot class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="canManage" label="الربح" :value="formatProjectCurrency(project.profit)" hint="الفرق بين السعر والتكلفة." tone="teal">
                <template #icon><TrendingUp class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="canManage" label="التقدم العام" :value="`${project.progress_percentage}%`" hint="متوسط إنجاز المراحل المرتبطة بالمشروع." tone="sky">
                <template #icon><Layers3 class="h-5 w-5" /></template>
            </StatCard>

            <StatCard v-if="isClientPortal" label="القيمة التعاقدية" :value="formatProjectCurrency(project.financial_summary.contractual_value)" hint="إجمالي القيمة المعتمدة للمشروع وفق العقود والمستندات المرتبطة." tone="slate">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="isClientPortal" label="إجمالي المطالبات" :value="formatProjectCurrency(project.financial_summary.claims_total)" hint="إجمالي المطالبات المرتبطة بالمشروع." tone="amber">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="isClientPortal" label="إجمالي الفواتير" :value="formatProjectCurrency(project.financial_summary.invoices_total)" hint="إجمالي الفواتير المرتبطة بالمشروع." tone="teal">
                <template #icon><BanknoteArrowDown class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="isClientPortal" label="التقدم العام" :value="`${project.progress_percentage}%`" hint="متوسط إنجاز المراحل المعتمدة للعرض داخل البوابة." tone="sky">
                <template #icon><Layers3 class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <StatCard label="إجمالي الدفعات" :value="formatProjectCurrency(project.payment_summary.agreed)" hint="مجموع الدفعات المسجلة على المشروع." tone="slate">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="إجمالي المحصل" :value="formatProjectCurrency(project.payment_summary.received)" hint="المبالغ التي تم تحصيلها عبر الإيصالات." tone="teal">
                <template #icon><BanknoteArrowDown class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="إجمالي المتبقي" :value="formatProjectCurrency(project.payment_summary.remaining)" hint="المبالغ التي لم تُحصّل بعد على المشروع." tone="amber">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <section class="app-surface p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-slate-900">الملخص المالي بعد التغييرات</h2>
                    <p class="mt-2 text-sm text-slate-600">يوضح قيمة المشروع الأساسية ومجموع طلبات التغيير المعتمدة وتأثيرها على الفواتير والمطالبات.</p>
                </div>
                <StatusBadge :label="project.is_closed_like ? 'المشروع مغلق أو مسلّم' : 'المشروع مفتوح'" :tone="project.is_closed_like ? 'amber' : 'teal'" />
            </div>

            <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">قيمة المشروع الأساسية</p>
                    <p class="mt-3 text-2xl font-black text-slate-900">{{ formatProjectCurrency(project.financial_summary.base_project_value) }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">مجموع CRs المعتمدة</p>
                    <p class="mt-3 text-2xl font-black text-slate-900">{{ formatProjectCurrency(project.financial_summary.approved_change_requests_total) }}</p>
                </div>
                <div class="rounded-3xl border border-slate-900 bg-slate-900 px-5 py-4 text-white">
                    <p class="text-sm font-semibold text-slate-200">الإجمالي الكلي</p>
                    <p class="mt-3 text-2xl font-black">{{ formatProjectCurrency(project.financial_summary.grand_total) }}</p>
                </div>
                <div class="rounded-3xl border border-emerald-200 bg-emerald-50 px-5 py-4">
                    <p class="text-sm font-semibold text-emerald-800">المحصل الإجمالي</p>
                    <p class="mt-3 text-2xl font-black text-emerald-900">{{ formatProjectCurrency(project.financial_summary.collected_total) }}</p>
                </div>
                <div class="rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4">
                    <p class="text-sm font-semibold text-amber-800">المتبقي الإجمالي</p>
                    <p class="mt-3 text-2xl font-black text-amber-900">{{ formatProjectCurrency(project.financial_summary.outstanding_total) }}</p>
                </div>
                <div class="rounded-3xl border border-sky-200 bg-sky-50 px-5 py-4">
                    <p class="text-sm font-semibold text-sky-800">القيمة التعاقدية</p>
                    <p class="mt-3 text-2xl font-black text-sky-900">{{ formatProjectCurrency(project.financial_summary.contractual_value) }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">فواتير المشروع الأساسية</p>
                    <p class="mt-3 text-lg font-bold text-slate-900">{{ formatProjectCurrency(project.financial_summary.base_invoices_total) }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">مطالبات المشروع الأساسية</p>
                    <p class="mt-3 text-lg font-bold text-slate-900">{{ formatProjectCurrency(project.financial_summary.base_claims_total) }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">فواتير CRs</p>
                    <p class="mt-3 text-lg font-bold text-slate-900">{{ formatProjectCurrency(project.financial_summary.change_request_invoices_total) }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">مطالبات CRs</p>
                    <p class="mt-3 text-lg font-bold text-slate-900">{{ formatProjectCurrency(project.financial_summary.change_request_claims_total) }}</p>
                </div>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-[1.05fr,0.95fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-500">العميل</p>
                        <h2 class="mt-2 text-2xl font-black text-slate-900">{{ project.client.name }}</h2>
                        <p class="mt-2 text-sm text-slate-600">{{ project.client.company_name || 'بدون اسم شركة' }}</p>
                    </div>
                    <StatusBadge :label="project.status_label" :tone="projectStatusTone[project.status] || 'slate'" />
                </div>

                <div class="mt-8 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">نوع المشروع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ project.type_label }}</p>
                    </div>
                    <div v-if="canManage" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">نسبة الربح</p>
                        <p class="mt-2 font-bold text-slate-900">{{ project.profit_percentage.toFixed(2) }}%</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">عملة المشروع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ project.currency_label }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">تاريخ البداية</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(project.start_date) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">التسليم المتوقع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(project.expected_delivery_date) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">التسليم الفعلي</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(project.actual_delivery_date) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">التواصل</p>
                        <p class="mt-2 font-bold text-slate-900">{{ project.client.contact_person || 'غير محدد' }}</p>
                        <p class="mt-2 text-sm text-slate-600" dir="ltr">{{ project.client.phone || 'لا يوجد هاتف' }}</p>
                    </div>
                </div>

                <div v-if="project.notes" class="mt-8 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">ملاحظات المشروع</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700">{{ project.notes }}</p>
                </div>
            </section>

            <aside class="space-y-6">
                <section class="app-surface p-6">
                    <p class="text-sm font-semibold text-slate-600">شعار المشروع</p>
                    <div class="mt-4 rounded-3xl border border-dashed border-slate-300 bg-slate-50 p-5">
                        <img v-if="project.logo_url" :src="project.logo_url" :alt="project.name" class="mx-auto h-48 w-full rounded-2xl bg-white object-contain" />
                        <div v-else class="py-12 text-center text-sm text-slate-500">
                            لا يوجد شعار مرفوع لهذا المشروع حتى الآن.
                        </div>
                    </div>
                </section>

                <section class="app-surface p-6">
                    <p class="text-sm font-semibold text-slate-600">بيانات العميل</p>
                    <div class="mt-4 space-y-3 text-sm text-slate-700">
                        <p><span class="font-semibold">الاسم:</span> {{ project.client.name }}</p>
                        <p><span class="font-semibold">الشركة:</span> {{ project.client.company_name || 'غير متوفر' }}</p>
                        <p><span class="font-semibold">البريد:</span> <span dir="ltr">{{ project.client.email || 'غير متوفر' }}</span></p>
                        <p><span class="font-semibold">الهاتف:</span> <span dir="ltr">{{ project.client.phone || 'غير متوفر' }}</span></p>
                    </div>
                </section>

                <section v-if="project.contract || project.quotation" class="app-surface p-6">
                    <p class="text-sm font-semibold text-slate-600">مصدر المشروع</p>
                    <div class="mt-4 space-y-4 text-sm text-slate-700">
                        <div v-if="project.quotation" class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="font-semibold text-slate-900">عرض السعر</p>
                            <Link :href="project.quotation.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ project.quotation.quotation_number }}</Link>
                            <p class="mt-2 text-slate-500">{{ project.quotation.title }}</p>
                        </div>

                        <div v-if="project.contract" class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="font-semibold text-slate-900">العقد</p>
                            <Link :href="project.contract.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ project.contract.contract_number }}</Link>
                            <p class="mt-2 text-slate-500">{{ project.contract.status_label }}</p>
                        </div>
                    </div>
                </section>
            </aside>
        </div>

        <section class="app-surface overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">طلبات التغيير</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ project.change_requests_summary.count }} طلب تغيير مرتبط بهذا المشروع.</p>
                </div>
                <div class="flex flex-wrap gap-4 text-sm text-slate-600">
                    <span>القيمة المعتمدة: {{ formatProjectCurrency(project.change_requests_summary.approved_value_total) }}</span>
                    <span v-if="canManage">التكلفة: {{ formatProjectCurrency(project.change_requests_summary.cost_total) }}</span>
                    <span v-if="canManage">الربح: {{ formatProjectCurrency(project.change_requests_summary.profit_total) }}</span>
                    <Link v-if="project.change_requests_summary.create_url" :href="project.change_requests_summary.create_url" class="app-button-secondary">
                        {{ isClientPortal ? 'إرسال مهمة / طلب تعديل' : 'إنشاء CR جديد' }}
                    </Link>
                </div>
            </div>

            <div v-if="project.change_requests.length" class="app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">CR</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">السياق والحالة</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">القيم والمستندات</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold tracking-[0.18em] text-slate-500">الإجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="changeRequest in project.change_requests" :key="changeRequest.id">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900" dir="ltr">{{ changeRequest.cr_number }}</p>
                                <p class="mt-2 font-semibold text-slate-800">{{ changeRequest.title }}</p>
                                <p class="mt-2 text-sm text-slate-500">التاريخ: {{ formatDate(changeRequest.request_date) }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <div class="flex flex-wrap gap-2">
                                    <StatusBadge :label="changeRequest.status_label" tone="slate" />
                                    <StatusBadge :label="changeRequest.execution_context_label" :tone="changeRequest.execution_context === 'during_execution' ? 'teal' : (changeRequest.execution_context === 'after_delivery' ? 'amber' : 'rose')" />
                                </div>
                                <p class="mt-3">حالة المشروع عند الإنشاء: {{ changeRequest.project_status_at_creation_label }}</p>
                                <div class="mt-4">
                                    <div class="flex items-center justify-between gap-3 text-xs font-semibold text-slate-500">
                                        <span>نسبة الإنجاز</span>
                                        <span dir="ltr">{{ changeRequest.progress_percentage }}%</span>
                                    </div>
                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-400 transition-all duration-500"
                                            :style="{ width: `${changeRequest.progress_percentage}%` }"
                                        />
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p>القيمة: {{ formatProjectCurrency(changeRequest.selling_price) }}</p>
                                <p v-if="canManage" class="mt-2">التكلفة: {{ formatProjectCurrency(changeRequest.cost) }}</p>
                                <p v-if="canManage" class="mt-2 font-semibold text-emerald-700">الربح: {{ formatProjectCurrency(changeRequest.profit) }}</p>
                                <p class="mt-2 text-slate-500">عروض: {{ formatNumber(changeRequest.quotations_count) }} | مطالبات: {{ formatNumber(changeRequest.claims_count) }} | فواتير: {{ formatNumber(changeRequest.invoices_count) }}</p>
                            </td>
                            <td class="px-6 py-5">
                                <Link :href="changeRequest.show_url" class="app-button-secondary px-3 py-2">عرض</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد طلبات تغيير بعد" description="أضف أول CR لهذا المشروع لتوثيق التعديلات أو الطلبات الإضافية خلال التنفيذ أو بعده.">
                    <template #actions>
                        <Link v-if="project.change_requests_summary.create_url" :href="project.change_requests_summary.create_url" class="app-button">
                            {{ isClientPortal ? 'إرسال أول مهمة / طلب تعديل' : 'إضافة أول CR' }}
                        </Link>
                    </template>
                </EmptyState>
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">مراحل المشروع</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ project.stages.length }} مرحلة/مراحل مرتبطة بالمشروع.</p>
                </div>
                <Link v-if="canManage" :href="route('projects.stages.create', project.id)" class="app-button-secondary">إضافة مرحلة</Link>
            </div>

            <div v-if="project.stages.length" class="app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المرحلة</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الحالة</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">التواريخ</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الإنجاز</th>
                            <th v-if="canManage" class="px-6 py-4 text-left text-xs font-semibold tracking-[0.18em] text-slate-500">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="stage in project.stages" :key="stage.id" class="align-top">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900">{{ stage.name }}</p>
                                <p class="mt-1 text-sm text-slate-500">الترتيب: {{ formatNumber(stage.sort_order) }}</p>
                                <p v-if="stage.description" class="mt-2 text-sm leading-6 text-slate-600">{{ stage.description }}</p>
                            </td>
                            <td class="px-6 py-5">
                                <StatusBadge :label="stage.status_label" :tone="stageStatusTone[stage.status] || 'slate'" />
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p>البداية: {{ formatDate(stage.start_date) }}</p>
                                <p class="mt-2">النهاية المتوقعة: {{ formatDate(stage.expected_end_date) }}</p>
                                <p class="mt-2">التنفيذ الفعلي: {{ formatDate(stage.actual_completion_date) }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ stage.progress_percentage }}%</td>
                            <td v-if="canManage" class="px-6 py-5">
                                <div class="flex justify-start gap-2">
                                    <Link :href="route('project-stages.edit', stage.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                    <button type="button" class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="deleteStage(stage)">حذف</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد مراحل بعد" description="أضف أول مرحلة حتى تتمكن من تتبع التقدم الفعلي للمشروع وحساب نسبة الإنجاز العامة.">
                    <template #actions>
                        <Link v-if="canManage" :href="route('projects.stages.create', project.id)" class="app-button">إضافة أول مرحلة</Link>
                    </template>
                </EmptyState>
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">ملفات دراسة المشروع</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ isClientPortal ? 'اضغط على استعراض لقراءة الملفات المتاحة لك داخل البوابة.' : `${project.study_files.length} ملف/ملفات دراسة مسجلة ويمكنك تحديد ما يظهر للعميل منها.` }}
                    </p>
                </div>
                <Link v-if="canManage" :href="route('projects.study-files.create', project.id)" class="app-button-secondary">
                    <ImagePlus class="h-4 w-4" />
                    رفع ملف دراسة
                </Link>
            </div>

            <template v-if="project.study_files.length">
                <div class="grid gap-4 p-6 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="studyFile in project.study_files" :key="studyFile.id" class="rounded-3xl border border-slate-200 bg-white p-4">
                        <div class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-6">
                            <p class="text-sm font-semibold text-slate-500">{{ studyFile.preview_type === 'pdf' ? 'PDF' : (studyFile.preview_type === 'image' ? 'صورة' : 'معاينة محدودة') }}</p>
                            <p class="mt-2 text-base font-black text-slate-900">{{ studyFile.title }}</p>
                            <p class="mt-2 text-sm text-slate-500">{{ studyFile.original_file_name }}</p>
                        </div>

                        <div class="mt-4">
                            <p v-if="studyFile.description" class="text-sm leading-6 text-slate-600">{{ studyFile.description }}</p>
                            <p class="mt-3 text-sm text-slate-600">
                                {{ studyFile.visibility_label }}
                                <span v-if="canManage"> • {{ studyFile.is_client_viewable ? 'مرئي للعميل' : 'مخفي عن العميل' }}</span>
                            </p>
                            <p class="mt-2 text-sm text-slate-600">تاريخ الرفع: {{ formatDate(studyFile.created_at) }}</p>
                            <p v-if="canManage" class="mt-2 text-sm text-slate-600">رفع بواسطة: {{ studyFile.uploaded_by || 'النظام' }}</p>
                            <p v-if="!studyFile.supports_preview" class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-3 py-3 text-xs leading-6 text-amber-900">
                                هذه الصيغة لا تدعم المعاينة الآمنة داخل البوابة. يمكن إبقاؤها داخلية أو تغييرها إلى PDF/صورة عند الحاجة.
                            </p>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <Link :href="studyFile.viewer_url" class="app-button-secondary px-3 py-2">استعراض</Link>
                            <template v-if="canManage">
                                <Link :href="route('project-study-files.edit', studyFile.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                <button type="button" class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="deleteStudyFile(studyFile)">
                                    حذف
                                </button>
                            </template>
                        </div>
                    </article>
                </div>

                <div v-if="isClientPortal && project.legacy_attachments_hidden" class="px-6 pb-6">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm leading-7 text-slate-600">
                        تظهر هنا فقط الملفات التي تمت إتاحتها لحسابك داخل البوابة.
                    </div>
                </div>
            </template>

            <div v-else class="px-6 py-10">
                <EmptyState
                    title="لا توجد ملفات دراسة متاحة بعد"
                    :description="isClientPortal ? 'لا توجد ملفات دراسة متاحة للقراءة لهذا المشروع حاليًا.' : 'ارفع ملفًا جديدًا وحدد نوع الظهور وما إذا كان متاحًا للعميل.'"
                >
                    <template #actions>
                        <Link v-if="canManage" :href="route('projects.study-files.create', project.id)" class="app-button">رفع أول ملف دراسة</Link>
                    </template>
                </EmptyState>
            </div>
        </section>

        <section v-if="canManage" class="app-surface overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">مرفقات المشروع</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ project.attachments.length }} مرفق/مرفقات مرتبطة بهذا المشروع.</p>
                </div>
                <Link v-if="canManage" :href="route('projects.attachments.create', project.id)" class="app-button-secondary">
                    <ImagePlus class="h-4 w-4" />
                    رفع مرفق
                </Link>
            </div>

            <div v-if="project.attachments.length" class="grid gap-4 p-6 md:grid-cols-2 xl:grid-cols-3">
                <article v-for="attachment in project.attachments" :key="attachment.id" class="rounded-3xl border border-slate-200 bg-white p-4">
                    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-slate-50">
                        <img v-if="attachment.is_image" :src="attachment.url" :alt="attachment.title" class="h-40 w-full object-cover" />
                        <div v-else class="flex h-40 items-center justify-center text-sm font-semibold text-slate-400">ملف مرفق</div>
                    </div>

                    <div class="mt-4">
                        <p class="font-bold text-slate-900">{{ attachment.title }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ attachment.file_name }}</p>
                        <p class="mt-3 text-sm text-slate-600">{{ attachment.category_label }} • {{ formatFileSize(attachment.file_size) }}</p>
                        <p class="mt-2 text-sm text-slate-600">رفع بواسطة: {{ attachment.uploaded_by || 'النظام' }}</p>
                        <p v-if="attachment.notes" class="mt-3 text-sm leading-6 text-slate-600">{{ attachment.notes }}</p>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a :href="attachment.url" target="_blank" class="app-button-secondary px-3 py-2">عرض</a>
                        <template v-if="canManage">
                            <Link :href="route('project-attachments.edit', attachment.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                            <button type="button" class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="deleteAttachment(attachment)">حذف</button>
                        </template>
                    </div>
                </article>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد مرفقات بعد" description="ارفع مرفقًا جديدًا وحدد تصنيفه الصحيح ليظهر ضمن مستندات المشروع.">
                    <template #actions>
                        <Link v-if="canManage" :href="route('projects.attachments.create', project.id)" class="app-button">رفع أول مرفق</Link>
                    </template>
                </EmptyState>
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">المطالبات والفواتير المرتبطة</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ project.claims.length }} مطالبة و{{ project.invoices.length }} فاتورة مرتبطة بهذا المشروع عبر العرض أو العقد أو طلبات التغيير.
                    </p>
                </div>
            </div>

            <div class="grid gap-6 p-6 xl:grid-cols-2">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-base font-bold text-slate-900">المطالبات</h3>
                        <span class="text-sm font-semibold text-slate-500">{{ project.claims.length }} مطالبة</span>
                    </div>

                    <div v-if="project.claims.length" class="space-y-3">
                        <article v-for="claim in project.claims" :key="claim.id" class="rounded-3xl border border-slate-200 bg-white p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-black text-slate-900" dir="ltr">{{ claim.claim_number }}</p>
                                    <p class="mt-2 font-semibold text-slate-800">{{ claim.title }}</p>
                                    <p class="mt-2 text-sm text-slate-500">
                                        الإصدار: {{ formatDate(claim.issue_date) }} | الاستحقاق: {{ formatDate(claim.due_date) }}
                                    </p>
                                    <p v-if="claim.schedule_title" class="mt-2 text-sm text-slate-500">الدفعة العقدية: {{ claim.schedule_title }}</p>
                                    <p v-if="claim.invoice_number" class="mt-2 text-sm text-slate-500" dir="ltr">الفاتورة المرتبطة: {{ claim.invoice_number }}</p>
                                </div>
                                <StatusBadge :label="claim.status_label" :tone="claimStatusTone[claim.status] || 'slate'" />
                            </div>

                            <div class="mt-4 grid gap-3 md:grid-cols-3">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                    <p class="text-sm font-semibold text-slate-600">الإجمالي</p>
                                    <p class="mt-2 font-bold text-slate-900">{{ formatProjectCurrency(claim.total) }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-emerald-50 px-4 py-4">
                                    <p class="text-sm font-semibold text-emerald-700">المحصل</p>
                                    <p class="mt-2 font-bold text-emerald-800">{{ formatProjectCurrency(claim.collected_amount) }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-amber-50 px-4 py-4">
                                    <p class="text-sm font-semibold text-amber-700">المتبقي</p>
                                    <p class="mt-2 font-bold text-amber-800">{{ formatProjectCurrency(claim.remaining_amount) }}</p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <Link :href="claim.show_url" class="app-button-secondary px-3 py-2">عرض المطالبة</Link>
                                <a :href="claim.print_url" target="_blank" class="app-button-secondary px-3 py-2">
                                    <Printer class="h-4 w-4" />
                                    طباعة
                                </a>
                            </div>
                        </article>
                    </div>

                    <div v-else class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                        لا توجد مطالبات مرتبطة بهذا المشروع حتى الآن.
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-base font-bold text-slate-900">الفواتير</h3>
                        <span class="text-sm font-semibold text-slate-500">{{ project.invoices.length }} فاتورة</span>
                    </div>

                    <div v-if="project.invoices.length" class="space-y-3">
                        <article v-for="invoice in project.invoices" :key="invoice.id" class="rounded-3xl border border-slate-200 bg-white p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="font-black text-slate-900" dir="ltr">{{ invoice.invoice_number }}</p>
                                    <p class="mt-2 font-semibold text-slate-800">{{ invoice.title }}</p>
                                    <p class="mt-2 text-sm text-slate-500">
                                        الإصدار: {{ formatDate(invoice.issue_date) }} | الاستحقاق: {{ formatDate(invoice.due_date) }}
                                    </p>
                                    <p v-if="invoice.schedule_title" class="mt-2 text-sm text-slate-500">الدفعة العقدية: {{ invoice.schedule_title }}</p>
                                </div>
                                <StatusBadge :label="invoice.status_label" :tone="invoiceStatusTone[invoice.status] || 'slate'" />
                            </div>

                            <div class="mt-4 grid gap-3 md:grid-cols-3">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                    <p class="text-sm font-semibold text-slate-600">الإجمالي</p>
                                    <p class="mt-2 font-bold text-slate-900">{{ formatProjectCurrency(invoice.total) }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-emerald-50 px-4 py-4">
                                    <p class="text-sm font-semibold text-emerald-700">المدفوع</p>
                                    <p class="mt-2 font-bold text-emerald-800">{{ formatProjectCurrency(invoice.paid_amount) }}</p>
                                </div>
                                <div class="rounded-2xl border border-slate-200 bg-amber-50 px-4 py-4">
                                    <p class="text-sm font-semibold text-amber-700">المتبقي</p>
                                    <p class="mt-2 font-bold text-amber-800">{{ formatProjectCurrency(invoice.due_amount) }}</p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <Link :href="invoice.show_url" class="app-button-secondary px-3 py-2">عرض الفاتورة</Link>
                                <a :href="invoice.print_url" target="_blank" class="app-button-secondary px-3 py-2">
                                    <Printer class="h-4 w-4" />
                                    طباعة
                                </a>
                            </div>
                        </article>
                    </div>

                    <div v-else class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                        لا توجد فواتير مرتبطة بهذا المشروع حتى الآن.
                    </div>
                </div>
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">دفعات المشروع وإيصالاته</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ project.payments.length }} دفعة/دفعات مسجلة على هذا المشروع.</p>
                </div>
                <Link v-if="canManage" :href="route('projects.payments.create', project.id)" class="app-button">إضافة دفعة</Link>
            </div>

            <div v-if="project.payments.length" class="grid gap-4 p-6 xl:grid-cols-2">
                <article v-for="payment in project.payments" :key="payment.id" class="rounded-3xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-lg font-black text-slate-900">{{ payment.title }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ payment.payment_type_label }} • {{ payment.stage_name || 'غير مرتبطة بمرحلة' }}</p>
                            <div v-if="payment.claim" class="mt-3 rounded-2xl border border-sky-100 bg-sky-50 px-3 py-3 text-sm text-sky-900">
                                <p class="font-semibold" dir="ltr">{{ payment.claim.claim_number }}</p>
                                <p class="mt-1">{{ payment.claim.title }}</p>
                                <p class="mt-1 text-xs text-sky-700">
                                    {{ payment.claim.status_label }}
                                    <span v-if="payment.claim.invoice_number">• {{ payment.claim.invoice_number }}</span>
                                </p>
                            </div>
                        </div>
                        <StatusBadge :label="payment.status_label" :tone="paymentStatusTone[payment.status] || 'slate'" />
                    </div>

                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">قيمة الدفعة</p>
                            <p class="mt-2 font-bold text-slate-900">{{ formatProjectCurrency(payment.amount) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">النسبة</p>
                            <p class="mt-2 font-bold text-slate-900">{{ payment.percentage !== null ? `${payment.percentage.toFixed(2)}%` : 'غير محددة' }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">المحصّل</p>
                            <p class="mt-2 font-bold text-emerald-700">{{ formatProjectCurrency(payment.paid_amount) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">المتبقي</p>
                            <p class="mt-2 font-bold text-amber-700">{{ formatProjectCurrency(payment.remaining_amount) }}</p>
                        </div>
                    </div>

                    <div class="mt-4 text-sm text-slate-600">
                        <p>تاريخ الاستحقاق: {{ formatDate(payment.due_date) }}</p>
                        <p class="mt-2">تاريخ السداد: {{ formatDate(payment.paid_date) }}</p>
                        <p v-if="payment.notes" class="mt-2 leading-6">{{ payment.notes }}</p>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <template v-if="canManage">
                            <Link :href="route('project-payments.edit', payment.id)" class="app-button-secondary px-3 py-2">تعديل الدفعة</Link>
                            <Link :href="route('project-payments.receipts.create', payment.id)" class="app-button px-3 py-2">إضافة إيصال</Link>
                            <button type="button" class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="deletePayment(payment)">حذف</button>
                        </template>
                    </div>

                    <div class="mt-5 rounded-3xl border border-slate-200 bg-slate-50 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-base font-bold text-slate-900">الإيصالات</h3>
                            <span class="text-sm font-semibold text-slate-500">{{ payment.receipts.length }} إيصال/إيصالات</span>
                        </div>

                        <div v-if="payment.receipts.length" class="mt-4 space-y-3">
                            <div v-for="receipt in payment.receipts" :key="receipt.id" class="rounded-2xl border border-white bg-white px-4 py-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-bold text-slate-900" dir="ltr">{{ receipt.receipt_number }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ formatDate(receipt.receipt_date) }} • {{ receipt.payment_method_label }}</p>
                                    </div>
                                    <p class="font-bold text-emerald-700">{{ formatProjectCurrency(receipt.amount_received) }}</p>
                                </div>
                                <p v-if="receipt.received_by" class="mt-2 text-sm text-slate-600">المستلم: {{ receipt.received_by }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <Link :href="route('payment-receipts.show', receipt.id)" class="app-button-secondary px-3 py-2">عرض</Link>
                                    <Link v-if="canManage" :href="route('payment-receipts.edit', receipt.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                    <a :href="receipt.print_url" target="_blank" class="app-button-secondary px-3 py-2">
                                        <Printer class="h-4 w-4" />
                                        طباعة
                                    </a>
                                    <button v-if="canManage" type="button" class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="deleteReceipt(receipt)">حذف</button>
                                </div>
                            </div>
                        </div>

                        <div v-else class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-6 text-center text-sm text-slate-500">
                            لا توجد إيصالات مسجلة لهذه الدفعة بعد.
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد دفعات بعد" description="أضف دفعة جديدة ثم أنشئ إيصالات استلام عند تحصيل المبالغ أو أجزاء منها.">
                    <template #actions>
                        <Link v-if="canManage" :href="route('projects.payments.create', project.id)" class="app-button">إضافة أول دفعة</Link>
                    </template>
                </EmptyState>
            </div>
        </section>
    </div>
</template>
