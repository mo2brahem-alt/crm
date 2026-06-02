<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { FileDown, FileSignature, FolderKanban, Printer, ReceiptText } from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    contract: Object,
    company: Object,
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const contractCurrency = computed(() => props.contract.currency || 'EGP');
const formatContractCurrency = (value, currency = contractCurrency.value) => formatCurrency(value, currency || 'EGP');

const statusTone = {
    draft: 'slate',
    pending_approval: 'amber',
    approved: 'sky',
    active: 'teal',
    completed: 'emerald',
    cancelled: 'rose',
};

const scheduleStatusTone = {
    draft: 'slate',
    ready: 'sky',
    claimed: 'amber',
    invoiced: 'teal',
    completed: 'emerald',
    cancelled: 'rose',
};

const approveContract = () => {
    router.post(props.contract.approve_url);
};

const activateContract = () => {
    router.post(props.contract.activate_url);
};

const destroyContract = () => {
    if (!window.confirm(`هل تريد حذف العقد ${props.contract.contract_number}؟`)) {
        return;
    }

    router.delete(route('contracts.destroy', props.contract.id));
};
</script>

<template>
    <Head :title="contract.contract_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="العقود" :title="contract.contract_number" description="عرض كامل للعقد وعرض السعر المرتبط ودفعاته والمطالبات والفواتير الناتجة عنه وحالة المشروع.">
            <template #actions>
                <Link v-if="canManage" :href="route('contracts.edit', contract.id)" class="app-button-secondary">تعديل</Link>
                <button v-if="canManage && contract.can_approve" type="button" class="app-button-secondary" @click="approveContract">اعتماد العقد</button>
                <button v-if="canManage && contract.can_activate" type="button" class="app-button" @click="activateContract">تفعيل العقد</button>
                <button v-if="canManage" type="button" class="rounded-2xl border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyContract">حذف</button>
                <a :href="contract.print_url" target="_blank" class="app-button">
                    <Printer class="h-4 w-4" />
                    طباعة
                </a>
                <a :href="contract.export_word_url" class="app-button-secondary">
                    <FileDown class="h-4 w-4" />
                    تصدير Word
                </a>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <StatCard label="إجمالي العقد" :value="formatContractCurrency(contract.total_amount)" hint="القيمة التعاقدية الحالية." tone="slate">
                <template #icon><FileSignature class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="دفعات العقد" :value="formatNumber(contract.payment_schedules.length)" hint="عدد الدفعات المعرّفة على العقد." tone="sky">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المطالبات" :value="formatNumber(contract.claims.length)" hint="المطالبات الناتجة عن العقد." tone="amber">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الفواتير" :value="formatNumber(contract.invoices.length)" hint="الفواتير الناتجة عن العقد." tone="teal">
                <template #icon><FolderKanban class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.08fr,0.92fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">{{ contract.title }}</h2>
                        <p class="mt-2 text-sm text-slate-600">العقد مرتبط بالعميل وبعرض السعر الأصلي، وتتحول دفعاته إلى مطالبات وفواتير عند الاعتماد ثم إلى مشروع عند التفعيل.</p>
                    </div>
                    <StatusBadge :label="contract.status_label" :tone="statusTone[contract.status] || 'slate'" />
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العميل</p>
                        <p class="mt-2 font-bold text-slate-900">{{ contract.client.name }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ contract.client.company_name || 'بدون اسم شركة' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">عرض السعر المرتبط</p>
                        <Link v-if="contract.quotation" :href="contract.quotation.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">
                            {{ contract.quotation.quotation_number }}
                        </Link>
                        <p v-if="contract.quotation" class="mt-2 text-sm text-slate-500">{{ contract.quotation.status_label }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ contract.currency_label }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">تاريخ العقد</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(contract.contract_date) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الاعتماد / التفعيل</p>
                        <p class="mt-2 text-sm text-slate-700">الاعتماد: {{ formatDate(contract.approved_at) }}</p>
                        <p class="mt-2 text-sm text-slate-700">التفعيل: {{ formatDate(contract.activated_at) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">البداية</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(contract.start_date) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">النهاية المتوقعة</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(contract.expected_end_date) }}</p>
                    </div>
                </div>

                <div v-if="contract.description" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">الوصف</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ contract.description }}</p>
                </div>

                <div v-if="contract.payment_terms" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">شروط الدفع</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ contract.payment_terms }}</p>
                </div>

                <div v-if="contract.terms" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">الشروط والأحكام</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ contract.terms }}</p>
                </div>
            </section>

            <aside class="space-y-6">
                <section class="app-surface p-6">
                    <h2 class="text-lg font-bold text-slate-900">المشروع الناتج</h2>
                    <div v-if="contract.project" class="mt-4 rounded-3xl border border-slate-200 bg-slate-50 px-5 py-5">
                        <p class="font-bold text-slate-900">{{ contract.project.name }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ contract.project.status_label }}</p>
                        <Link :href="contract.project.show_url" class="mt-4 inline-flex text-sm font-semibold text-slate-800 underline-offset-4 hover:underline">عرض المشروع</Link>
                    </div>
                    <EmptyState v-else title="لم يُنشأ مشروع بعد" description="سيُنشأ المشروع تلقائيًا عندما تتحول حالة العقد إلى فعال." />
                </section>

                <section v-if="contract.quotation" class="app-surface p-6">
                    <h2 class="text-lg font-bold text-slate-900">بنود عرض السعر</h2>
                    <div class="mt-4 space-y-3">
                        <div v-for="item in contract.quotation.items" :key="item.id" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="font-semibold text-slate-900">{{ item.item_name }}</p>
                            <p v-if="item.description" class="mt-2 text-sm text-slate-600">{{ item.description }}</p>
                            <p class="mt-2 text-sm text-slate-500" dir="ltr">
                                {{ item.quantity }} × {{ formatContractCurrency(item.unit_price, contract.quotation.currency || contract.currency) }} = {{ formatContractCurrency(item.total, contract.quotation.currency || contract.currency) }}
                            </p>
                        </div>
                    </div>
                </section>
            </aside>
        </div>

        <section class="app-surface overflow-hidden">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">دفعات العقد</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ contract.payment_schedules.length }} دفعة/دفعات معرفة على هذا العقد.</p>
                </div>
                <Link v-if="canManage" :href="route('contracts.edit', contract.id)" class="app-button-secondary">إدارة الدفعات</Link>
            </div>

            <div v-if="contract.payment_schedules.length" class="app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الدفعة</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">النوع والتاريخ</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">القيمة والحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="schedule in contract.payment_schedules" :key="schedule.id">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900">{{ schedule.title }}</p>
                                <p v-if="schedule.description" class="mt-2 text-sm text-slate-600">{{ schedule.description }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p>{{ schedule.payment_type_label }}</p>
                                <p class="mt-2">الاستحقاق: {{ formatDate(schedule.due_date) }}</p>
                                <p class="mt-2">الترتيب: {{ formatNumber(schedule.sort_order) }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p class="font-semibold text-slate-900">{{ formatContractCurrency(schedule.amount) }}</p>
                                <p class="mt-2">{{ schedule.percentage !== null ? `${schedule.percentage.toFixed(2)}%` : 'بدون نسبة' }}</p>
                                <div class="mt-3">
                                    <StatusBadge :label="schedule.status_label" :tone="scheduleStatusTone[schedule.status] || 'slate'" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="app-surface overflow-hidden">
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">المطالبات الناتجة</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ contract.claims.length }} مطالبة/مطالبات مرتبطة بالعقد.</p>
                    </div>
                    <Link v-if="canManage" :href="route('claims.create', { contract_id: contract.id })" class="app-button-secondary">مطالبة إضافية</Link>
                </div>

                <div v-if="contract.claims.length" class="divide-y divide-slate-200">
                    <div v-for="claim in contract.claims" :key="claim.id" class="px-6 py-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900" dir="ltr">{{ claim.claim_number }}</p>
                                <p class="mt-2 text-sm text-slate-700">{{ claim.title }}</p>
                                <p class="mt-2 text-sm text-slate-500">الإصدار: {{ formatDate(claim.issue_date) }} • الاستحقاق: {{ formatDate(claim.due_date) }}</p>
                            </div>
                            <div class="text-left">
                                <StatusBadge :label="claim.status_label" tone="slate" />
                                <p class="mt-3 text-sm font-semibold text-slate-900">{{ formatContractCurrency(claim.total, claim.currency || contract.currency) }}</p>
                                <Link :href="claim.show_url" class="mt-2 inline-flex text-sm font-semibold text-slate-700 underline-offset-4 hover:underline">عرض المطالبة</Link>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="px-6 py-10">
                    <EmptyState title="لا توجد مطالبات بعد" description="ستُنشأ المطالبات تلقائيًا عند اعتماد العقد إذا كانت دفعات العقد معرفة." />
                </div>
            </section>

            <section class="app-surface overflow-hidden">
                <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">الفواتير الناتجة</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ contract.invoices.length }} فاتورة/فواتير مرتبطة بالعقد.</p>
                    </div>
                    <Link v-if="canManage" :href="route('invoices.create', { contract_id: contract.id })" class="app-button-secondary">فاتورة إضافية</Link>
                </div>

                <div v-if="contract.invoices.length" class="divide-y divide-slate-200">
                    <div v-for="invoice in contract.invoices" :key="invoice.id" class="px-6 py-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900" dir="ltr">{{ invoice.invoice_number }}</p>
                                <p class="mt-2 text-sm text-slate-700">{{ invoice.title }}</p>
                                <p class="mt-2 text-sm text-slate-500">الإصدار: {{ formatDate(invoice.issue_date) }} • الاستحقاق: {{ formatDate(invoice.due_date) }}</p>
                            </div>
                            <div class="text-left">
                                <StatusBadge :label="invoice.status_label" tone="slate" />
                                <p class="mt-3 text-sm font-semibold text-slate-900">{{ formatContractCurrency(invoice.total, invoice.currency || contract.currency) }}</p>
                                <p class="mt-2 text-sm text-slate-500">مدفوع: {{ formatContractCurrency(invoice.paid_amount, invoice.currency || contract.currency) }}</p>
                                <Link :href="invoice.show_url" class="mt-2 inline-flex text-sm font-semibold text-slate-700 underline-offset-4 hover:underline">عرض الفاتورة</Link>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="px-6 py-10">
                    <EmptyState title="لا توجد فواتير بعد" description="ستُنشأ الفواتير تلقائيًا عند اعتماد العقد إذا كانت دفعات العقد معرفة." />
                </div>
            </section>
        </div>
    </div>
</template>
