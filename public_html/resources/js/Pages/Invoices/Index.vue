<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import MobileEntityCard from '@/Components/ui/MobileEntityCard.vue';
import DataTableShell from '@/Components/ui/DataTableShell.vue';
import FilterToolbar from '@/Components/ui/FilterToolbar.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { FileSpreadsheet, Plus, ShieldCheck, Wallet } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    invoices: Object,
    filters: Object,
    stats: Object,
    clients: Array,
    invoiceStatuses: Array,
});

const filterState = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    client_id: props.filters.client_id ?? '',
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const hasFilters = computed(() => Object.values(filterState).some(Boolean));
const formatInvoiceCurrency = (value, currency) => formatCurrency(value, currency || 'EGP');

const statusTone = {
    draft: 'slate',
    issued: 'sky',
    partially_paid: 'amber',
    paid: 'emerald',
    overdue: 'rose',
    cancelled: 'slate',
};

const applyFilters = () => {
    router.get(
        route('invoices.index'),
        {
            search: filterState.search || undefined,
            status: filterState.status || undefined,
            client_id: filterState.client_id || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    filterState.search = '';
    filterState.status = '';
    filterState.client_id = '';
    applyFilters();
};

const destroyInvoice = (invoice) => {
    if (!window.confirm(`هل تريد حذف الفاتورة ${invoice.invoice_number}؟`)) {
        return;
    }

    router.delete(route('invoices.destroy', invoice.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="الفواتير" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="الدورة المالية"
            title="الفواتير"
            description="واجهة الفواتير تركّز على حالة السداد، المتبقي، وربط المستند بالعميل والعقد والمشروع."
        >
            <template #actions>
                <Link v-if="canManage" :href="route('invoices.create')" class="app-button">
                    <Plus class="h-4 w-4" />
                    فاتورة جديدة
                </Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <StatCard label="إجمالي الفواتير" :value="formatNumber(stats.total)" hint="كل الفواتير المسجلة داخل النظام." tone="slate">
                <template #icon><FileSpreadsheet class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الفواتير المدفوعة" :value="formatNumber(stats.paid)" hint="فواتير تم سدادها بالكامل." tone="teal">
                <template #icon><ShieldCheck class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الفواتير المتأخرة" :value="formatNumber(stats.overdue)" hint="فواتير تجاوزت تاريخ الاستحقاق وما زالت غير مكتملة السداد." tone="amber">
                <template #icon><Wallet class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="فواتير العقود" :value="formatNumber(stats.contracts)" hint="الفواتير المرتبطة بعقود ودفعاتها." tone="sky">
                <template #icon><FileSpreadsheet class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <FilterToolbar
            title="فلترة الفواتير"
            description="اعرض الفواتير حسب العميل والحالة مع إبراز المدفوع والمتبقي والربط التشغيلي."
        >
            <form class="grid gap-4 xl:grid-cols-[1.2fr,0.8fr,0.8fr,auto]" @submit.prevent="applyFilters">
                <div>
                    <label class="app-label" for="search">بحث</label>
                    <input id="search" v-model="filterState.search" type="text" class="app-input" placeholder="رقم الفاتورة أو العميل أو العقد أو عرض السعر" />
                </div>
                <div>
                    <label class="app-label" for="client_id">العميل</label>
                    <select id="client_id" v-model="filterState.client_id" class="app-input">
                        <option value="">كل العملاء</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="app-label" for="status">الحالة</label>
                    <select id="status" v-model="filterState.status" class="app-input">
                        <option value="">كل الحالات</option>
                        <option v-for="status in invoiceStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                </div>
                <div class="flex items-end gap-3">
                    <button type="submit" class="app-button">تطبيق</button>
                    <button v-if="hasFilters" type="button" class="app-button-secondary" @click="resetFilters">إعادة ضبط</button>
                </div>
            </form>
        </FilterToolbar>

        <DataTableShell title="قائمة الفواتير" :description="`${invoices.total} فاتورة ضمن نتائج البحث الحالية.`">
            <div v-if="invoices.data.length" class="space-y-3 md:hidden">
                <MobileEntityCard
                    v-for="invoice in invoices.data"
                    :key="`mobile-${invoice.id}`"
                    :title="invoice.title"
                    :subtitle="invoice.invoice_number"
                    :badge-label="invoice.status_label"
                    :badge-tone="statusTone[invoice.status] || 'slate'"
                    :icon="FileSpreadsheet"
                >
                    <template #meta>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">العميل</p>
                            <p class="app-mobile-card__meta-value">{{ invoice.client_name }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">المشروع</p>
                            <p class="app-mobile-card__meta-value">{{ invoice.project_name || 'بدون مشروع' }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">الإجمالي</p>
                            <p class="app-mobile-card__meta-value metric-value">{{ formatInvoiceCurrency(invoice.total, invoice.currency) }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">المتبقي</p>
                            <p class="app-mobile-card__meta-value metric-value">{{ formatInvoiceCurrency(invoice.due_amount, invoice.currency) }}</p>
                        </div>
                    </template>

                    <template #footer>
                        <div class="space-y-1 text-xs leading-6 text-slate-500">
                            <p v-if="invoice.claim_number">المطالبة: {{ invoice.claim_number }}</p>
                            <p>المدفوع: {{ formatInvoiceCurrency(invoice.paid_amount, invoice.currency) }}</p>
                            <p>الاستحقاق: {{ formatDate(invoice.due_date) }}</p>
                        </div>
                    </template>

                    <template #actions>
                        <Link :href="route('invoices.show', invoice.id)" class="app-button-secondary px-3">عرض</Link>
                        <template v-if="canManage">
                            <Link :href="route('invoices.edit', invoice.id)" class="app-button-secondary px-3">تعديل</Link>
                            <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyInvoice(invoice)">حذف</button>
                        </template>
                    </template>
                </MobileEntityCard>
            </div>

            <div v-if="invoices.data.length" class="hidden md:block app-table-scroll">
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>الفاتورة</th>
                            <th>الربط</th>
                            <th>القيم</th>
                            <th class="text-left">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="invoice in invoices.data" :key="invoice.id">
                            <td>
                                <p class="font-bold text-slate-950" dir="ltr">{{ invoice.invoice_number }}</p>
                                <p class="mt-2 text-sm text-slate-700">{{ invoice.title }}</p>
                                <p class="mt-2 text-sm text-slate-500">الإصدار: {{ formatDate(invoice.issue_date) }}</p>
                                <div class="mt-3">
                                    <StatusBadge :label="invoice.status_label" :tone="statusTone[invoice.status] || 'slate'" />
                                </div>
                            </td>
                            <td>
                                <p class="font-semibold text-slate-800">{{ invoice.client_name }}</p>
                                <p class="mt-2">عرض السعر: {{ invoice.quotation_number || 'غير محدد' }}</p>
                                <p class="mt-2">العقد: {{ invoice.contract_number || 'غير محدد' }}</p>
                                <p v-if="invoice.claim_number" class="mt-2">المطالبة: {{ invoice.claim_number }}</p>
                                <p class="mt-2">الدفعة: {{ invoice.schedule_title || 'غير محددة' }}</p>
                                <p class="mt-2">المشروع: {{ invoice.project_name || 'بدون مشروع' }}</p>
                            </td>
                            <td>
                                <p>الإجمالي: {{ formatInvoiceCurrency(invoice.total, invoice.currency) }}</p>
                                <p class="mt-2 text-emerald-700">المدفوع: {{ formatInvoiceCurrency(invoice.paid_amount, invoice.currency) }}</p>
                                <p class="mt-2 text-amber-700">المتبقي: {{ formatInvoiceCurrency(invoice.due_amount, invoice.currency) }}</p>
                                <p class="mt-2 text-slate-500">{{ invoice.currency_label }}</p>
                            </td>
                            <td>
                                <div class="flex justify-start gap-2">
                                    <Link :href="route('invoices.show', invoice.id)" class="app-button-secondary px-3 py-2">عرض</Link>
                                    <template v-if="canManage">
                                        <Link :href="route('invoices.edit', invoice.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                        <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyInvoice(invoice)">
                                            حذف
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد فواتير بعد" description="ستظهر هنا الفواتير اليدوية والتلقائية الناتجة عن العقود والمشاريع." />
            </div>
        </DataTableShell>

        <div class="flex justify-end">
            <PaginationLinks :links="invoices.links" />
        </div>
    </div>
</template>
