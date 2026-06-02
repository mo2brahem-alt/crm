<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link } from '@inertiajs/vue3';
import {
    BadgeDollarSign,
    BriefcaseBusiness,
    FileCheck2,
    FolderKanban,
    ReceiptText,
    UserRound,
} from 'lucide-vue-next';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    client: {
        type: Object,
        required: true,
    },
    portal_account: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    financial_totals_by_currency: {
        type: Array,
        required: true,
    },
    projects: {
        type: Array,
        required: true,
    },
    financial: {
        type: Object,
        required: true,
    },
    execution: {
        type: Object,
        required: true,
    },
    study_files: {
        type: Array,
        required: true,
    },
});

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

const formatMoney = (value, currency = 'EGP') => formatCurrency(value, currency);
</script>

<template>
    <Head :title="client.name" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="العملاء"
            :title="client.name"
            :description="client.company_name || 'ملف العميل الشامل للمشاريع والتنفيذ والذمم والمستندات.'"
        >
            <template #actions>
                <Link :href="route('clients.edit', client.id)" class="app-button-secondary">تعديل العميل</Link>
                <Link :href="route('clients.index')" class="app-button-secondary">العودة إلى العملاء</Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
            <StatCard label="عدد المشاريع" :value="formatNumber(summary.projects_count)" hint="كل مشاريع العميل الحالية." tone="slate">
                <template #icon><FolderKanban class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المشاريع الجارية" :value="formatNumber(summary.active_projects_count)" hint="المشاريع المفتوحة أو قيد التنفيذ." tone="teal">
                <template #icon><BriefcaseBusiness class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المشاريع المكتملة" :value="formatNumber(summary.completed_projects_count)" hint="المشاريع المكتملة أو المسلمة أو المغلقة." tone="sky">
                <template #icon><FileCheck2 class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="العقود" :value="formatNumber(summary.contracts_count)" hint="العقود المرتبطة بالعميل." tone="slate">
                <template #icon><BadgeDollarSign class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المطالبات" :value="formatNumber(summary.claims_count)" hint="كل المطالبات عبر مشاريع العميل." tone="amber">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الفواتير" :value="formatNumber(summary.invoices_count)" hint="كل الفواتير عبر مشاريع العميل." tone="emerald">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.05fr,0.95fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex flex-col items-start gap-4 sm:flex-row">
                    <img
                        v-if="client.logo_url"
                        :src="client.logo_url"
                        :alt="client.name"
                        class="h-20 w-20 rounded-3xl border border-slate-200 object-cover"
                    />
                    <div
                        v-else
                        class="flex h-20 w-20 items-center justify-center rounded-3xl bg-slate-100 text-2xl font-black text-slate-700"
                    >
                        {{ client.name?.charAt(0) }}
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-2xl font-black text-slate-950">{{ client.name }}</h2>
                        <p class="mt-2 text-sm text-slate-600">{{ client.company_name || 'بدون اسم شركة' }}</p>
                        <p class="mt-2 text-sm text-slate-600">{{ client.contact_person || 'بدون مسؤول تواصل محدد' }}</p>
                    </div>
                </div>

                <div class="mt-8 grid gap-4 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الهاتف</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ client.phone || 'غير متوفر' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">البريد</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ client.email || 'غير متوفر' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4 md:col-span-2">
                        <p class="text-sm font-semibold text-slate-600">العنوان</p>
                        <p class="mt-2 font-bold text-slate-900">{{ client.address || 'غير متوفر' }}</p>
                    </div>
                </div>

                <div v-if="client.notes" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">ملاحظات</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700">{{ client.notes }}</p>
                </div>
            </section>

            <section class="app-surface p-6 sm:p-8">
                <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center">
                    <div class="rounded-2xl bg-slate-100 p-3 text-slate-700">
                        <UserRound class="h-5 w-5" />
                    </div>
                    <div>
                        <h2 class="text-xl font-black text-slate-950">حساب البوابة</h2>
                        <p class="mt-1 text-sm text-slate-600">حالة حساب دخول العميل وربطه بملفه الحالي.</p>
                    </div>
                </div>

                <div class="mt-6 grid gap-4">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الحالة</p>
                        <p class="mt-2 font-bold text-slate-900">{{ portal_account.has_account ? 'مفعل' : 'لا يوجد حساب بعد' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">اسم الحساب</p>
                        <p class="mt-2 font-bold text-slate-900">{{ portal_account.name || 'غير متوفر' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">بريد الحساب</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ portal_account.email || 'غير متوفر' }}</p>
                    </div>
                    <div class="rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-4 text-sm text-slate-500">
                        آخر دخول غير متاح حاليًا لأن النظام لا يخزن سجل دخول منفصل في هذه البنية.
                    </div>
                </div>
            </section>
        </div>

        <section class="app-surface p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-slate-950">الإجماليات المالية حسب العملة</h2>
                    <p class="mt-2 text-sm text-slate-600">للحفاظ على الدقة، تُعرض إجماليات العميل هنا مجمعة حسب عملة المشاريع بدل خلط عملات مختلفة في رقم واحد.</p>
                </div>
                <span class="app-soft-badge">{{ financial_totals_by_currency.length }} مجموعة عملات</span>
            </div>

            <div class="mt-6 grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="bucket in financial_totals_by_currency"
                    :key="bucket.currency"
                    class="rounded-3xl border border-slate-200 bg-slate-50 p-5"
                >
                    <p class="text-sm font-semibold text-slate-600">{{ bucket.currency_label }}</p>
                    <div class="mt-4 space-y-2 text-sm text-slate-700">
                        <p>التعاقدي: <span class="font-bold text-slate-900">{{ formatMoney(bucket.contractual_total, bucket.currency) }}</span></p>
                        <p>المطالبات: <span class="font-bold text-slate-900">{{ formatMoney(bucket.claims_total, bucket.currency) }}</span></p>
                        <p>الفواتير: <span class="font-bold text-slate-900">{{ formatMoney(bucket.invoices_total, bucket.currency) }}</span></p>
                        <p class="text-emerald-700">المحصل: <span class="font-bold">{{ formatMoney(bucket.collected_total, bucket.currency) }}</span></p>
                        <p class="text-amber-700">المتبقي: <span class="font-bold">{{ formatMoney(bucket.outstanding_total, bucket.currency) }}</span></p>
                    </div>
                </article>
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">قائمة مشاريع العميل</h2>
                <p class="mt-1 text-sm text-slate-600">عرض شامل للمشاريع مع المؤشرات التنفيذية والمالية لكل مشروع.</p>
            </div>

            <div v-if="projects.length" class="app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المشروع</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">التنفيذ</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الماليات</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold tracking-[0.18em] text-slate-500">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="project in projects" :key="project.id" class="align-top">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900">{{ project.name }}</p>
                                <p class="mt-2 text-sm text-slate-500">{{ project.currency_label }}</p>
                                <p class="mt-2 text-sm text-slate-600">آخر نشاط: {{ formatDate(project.latest_activity_date) }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <div class="flex flex-wrap gap-2">
                                    <StatusBadge :label="project.status_label" :tone="projectStatusTone[project.status] || 'slate'" />
                                </div>
                                <p class="mt-3">التقدم: {{ project.progress_percentage }}%</p>
                                <p class="mt-2">البداية: {{ formatDate(project.start_date) }}</p>
                                <p class="mt-2">التسليم المتوقع: {{ formatDate(project.expected_delivery_date) }}</p>
                                <p class="mt-2">المراحل: {{ formatNumber(project.stages_count) }} | المرفقات: {{ formatNumber(project.attachments_count) }} | ملفات الدراسة: {{ formatNumber(project.study_files_count) }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p>التعاقدي: {{ formatMoney(project.contractual_value, project.currency) }}</p>
                                <p class="mt-2">المطالبات: {{ formatMoney(project.claims_total, project.currency) }}</p>
                                <p class="mt-2">الفواتير: {{ formatMoney(project.invoices_total, project.currency) }}</p>
                                <p class="mt-2 text-emerald-700">المحصل: {{ formatMoney(project.collected_total, project.currency) }}</p>
                                <p class="mt-2 text-amber-700">المتبقي: {{ formatMoney(project.outstanding_total, project.currency) }}</p>
                                <p class="mt-2 text-slate-500">دفعات: {{ formatNumber(project.payments_count) }} | مطالبات: {{ formatNumber(project.claims_count) }} | فواتير: {{ formatNumber(project.invoices_count) }}</p>
                            </td>
                            <td class="px-6 py-5">
                                <Link :href="project.show_url" class="app-button-secondary px-3 py-2">عرض المشروع</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد مشاريع مرتبطة بهذا العميل" description="لم يتم تسجيل مشاريع لهذا العميل بعد داخل النظام الحالي." />
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">ملفات دراسة المشروع</h2>
                <p class="mt-1 text-sm text-slate-600">عرض كل ملفات الدراسة المرفوعة على مشاريع العميل مع حالة ظهورها داخل البوابة وهوية من رفعها.</p>
            </div>

            <div v-if="study_files.length" class="app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الملف</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المشروع</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الظهور</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الرفع</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold tracking-[0.18em] text-slate-500">الإجراء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="studyFile in study_files" :key="studyFile.id" class="align-top">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900">{{ studyFile.title }}</p>
                                <p class="mt-2 text-sm text-slate-500">{{ studyFile.original_file_name }}</p>
                                <p v-if="studyFile.description" class="mt-2 text-sm text-slate-600">{{ studyFile.description }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p class="font-semibold text-slate-900">{{ studyFile.project_name }}</p>
                                <p class="mt-2">{{ studyFile.preview_type === 'pdf' ? 'PDF' : (studyFile.preview_type === 'image' ? 'صورة' : 'صيغة داخلية') }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p>{{ studyFile.visibility_label }}</p>
                                <p class="mt-2 font-semibold" :class="studyFile.is_client_viewable ? 'text-emerald-700' : 'text-slate-500'">
                                    {{ studyFile.is_client_viewable ? 'مرئي داخل البوابة' : 'مخفي عن العميل' }}
                                </p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p>{{ studyFile.uploaded_by || 'النظام' }}</p>
                                <p class="mt-2">{{ formatDate(studyFile.created_at) }}</p>
                            </td>
                            <td class="px-6 py-5">
                                <Link :href="studyFile.viewer_url" class="app-button-secondary px-3 py-2">استعراض</Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد ملفات دراسة مرتبطة بهذا العميل" description="لم يتم رفع أي ملفات دراسة على مشاريع هذا العميل داخل النظام الحالي حتى الآن." />
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-[1.2fr,0.8fr]">
            <section class="app-surface overflow-hidden">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h2 class="text-lg font-bold text-slate-900">الملخص المالي المجمّع</h2>
                    <p class="mt-1 text-sm text-slate-600">كل المطالبات والفواتير والدفعات والإيصالات الخاصة بالعميل عبر جميع مشاريعه.</p>
                </div>

                <div class="grid gap-6 p-6 xl:grid-cols-2">
                    <div class="space-y-3">
                        <h3 class="text-base font-bold text-slate-900">المطالبات</h3>
                        <div v-if="financial.claims.length" class="space-y-3">
                            <article v-for="claim in financial.claims" :key="claim.id" class="rounded-3xl border border-slate-200 bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-bold text-slate-900" dir="ltr">{{ claim.claim_number }}</p>
                                        <p class="mt-1 text-sm text-slate-600">{{ claim.project_name || 'بدون مشروع مباشر' }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ claim.title }}</p>
                                    </div>
                                    <StatusBadge :label="claim.status_label" :tone="claimStatusTone[claim.status] || 'slate'" />
                                </div>
                                <p class="mt-3 text-sm text-slate-600">الإجمالي: {{ formatMoney(claim.total, claim.currency) }}</p>
                                <p class="mt-2 text-sm text-emerald-700">المحصل: {{ formatMoney(claim.collected_amount, claim.currency) }}</p>
                                <p class="mt-2 text-sm text-amber-700">المتبقي: {{ formatMoney(claim.remaining_amount, claim.currency) }}</p>
                            </article>
                        </div>
                        <div v-else class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                            لا توجد مطالبات لهذا العميل.
                        </div>
                    </div>

                    <div class="space-y-3">
                        <h3 class="text-base font-bold text-slate-900">الفواتير</h3>
                        <div v-if="financial.invoices.length" class="space-y-3">
                            <article v-for="invoice in financial.invoices" :key="invoice.id" class="rounded-3xl border border-slate-200 bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="font-bold text-slate-900" dir="ltr">{{ invoice.invoice_number }}</p>
                                        <p class="mt-1 text-sm text-slate-600">{{ invoice.project_name || 'بدون مشروع مباشر' }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ invoice.title }}</p>
                                    </div>
                                    <StatusBadge :label="invoice.status_label" :tone="invoiceStatusTone[invoice.status] || 'slate'" />
                                </div>
                                <p class="mt-3 text-sm text-slate-600">الإجمالي: {{ formatMoney(invoice.total, invoice.currency) }}</p>
                                <p class="mt-2 text-sm text-emerald-700">المدفوع: {{ formatMoney(invoice.paid_amount, invoice.currency) }}</p>
                                <p class="mt-2 text-sm text-amber-700">المتبقي: {{ formatMoney(invoice.due_amount, invoice.currency) }}</p>
                            </article>
                        </div>
                        <div v-else class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                            لا توجد فواتير لهذا العميل.
                        </div>
                    </div>
                </div>
            </section>

            <section class="space-y-6">
                <section class="app-surface p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">الدفعات والإيصالات</h3>
                            <p class="mt-1 text-sm text-slate-600">متابعة التحصيلات الفعلية المسجلة على دفعات المشاريع.</p>
                        </div>
                        <span class="app-soft-badge">{{ financial.receipts.length }} إيصال</span>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                            <p class="text-sm font-semibold text-slate-600">عدد الدفعات</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(financial.payments.length) }}</p>
                        </div>

                        <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                            <p class="text-sm font-semibold text-slate-600">الإيصالات المسجلة</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(financial.receipts.length) }}</p>
                        </div>

                        <div class="rounded-3xl border border-slate-200 bg-white px-5 py-4">
                            <p class="text-sm font-semibold text-slate-600">أقرب الاستحقاقات</p>
                            <div v-if="financial.upcoming_dues.length" class="mt-4 space-y-3">
                                <div v-for="due in financial.upcoming_dues" :key="due.id" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                                    <p class="font-bold text-slate-900" dir="ltr">{{ due.invoice_number }}</p>
                                    <p class="mt-1 text-sm text-slate-600">{{ due.project_name || 'بدون مشروع مباشر' }}</p>
                                    <p class="mt-2 text-sm text-slate-500">الاستحقاق: {{ formatDate(due.due_date) }}</p>
                                    <p class="mt-2 text-sm text-amber-700">المتبقي: {{ formatMoney(due.due_amount, due.currency) }}</p>
                                </div>
                            </div>
                            <div v-else class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                                لا توجد استحقاقات قادمة ظاهرة في البيانات الحالية.
                            </div>
                        </div>
                    </div>
                </section>

                <section class="app-surface p-6">
                    <h3 class="text-lg font-bold text-slate-900">الملخص التنفيذي</h3>
                    <div class="mt-5 space-y-4">
                        <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                            <p class="text-sm font-semibold text-slate-600">المشاريع المتأخرة</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(execution.delayed_projects.length) }}</p>
                        </div>
                        <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                            <p class="text-sm font-semibold text-slate-600">المشاريع القريبة من التسليم</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(execution.near_delivery_projects.length) }}</p>
                        </div>
                        <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                            <p class="text-sm font-semibold text-slate-600">المشاريع المتوقفة</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(execution.on_hold_projects.length) }}</p>
                        </div>
                    </div>
                </section>
            </section>
        </div>
    </div>
</template>

