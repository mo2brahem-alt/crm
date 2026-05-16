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
import { FileSignature, FolderKanban, ReceiptText } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    contracts: Object,
    filters: Object,
    stats: Object,
    clients: Array,
    contractStatuses: Array,
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const formatContractCurrency = (value, currency) => formatCurrency(value, currency || 'EGP');

const filterState = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    client_id: props.filters.client_id ?? '',
});

const statusTone = {
    draft: 'slate',
    pending_approval: 'amber',
    approved: 'sky',
    active: 'teal',
    completed: 'emerald',
    cancelled: 'rose',
};

const hasFilters = computed(() => Object.values(filterState).some(Boolean));

const applyFilters = () => {
    router.get(
        route('contracts.index'),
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

const destroyContract = (contract) => {
    if (!window.confirm(`هل تريد حذف العقد ${contract.contract_number}؟`)) {
        return;
    }

    router.delete(route('contracts.destroy', contract.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="العقود" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="دورة العمل"
            title="العقود"
            description="العقد هو المرحلة الرسمية بعد قبول عرض السعر، ومنه تبدأ دورة المطالبات والفواتير والمشروع بصورة موثقة وواضحة."
        >
            <template #actions>
                <Link
                    v-if="canManage"
                    :href="route('quotations.index', { status: 'accepted' })"
                    class="app-button"
                >
                    <FileSignature class="h-4 w-4" />
                    من عروض الأسعار المقبولة
                </Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <StatCard label="إجمالي العقود" :value="formatNumber(stats.total)" hint="كل العقود المسجلة داخل النظام." tone="slate">
                <template #icon><FileSignature class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="تم اعتمادها" :value="formatNumber(stats.approved)" hint="العقود الجاهزة لتوليد المطالبات والفواتير." tone="sky">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="العقود الفعالة" :value="formatNumber(stats.active)" hint="العقود التي فُعلت داخل النظام." tone="teal">
                <template #icon><FolderKanban class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="بعلاقات مشروع" :value="formatNumber(stats.withProjects)" hint="العقود التي أصبح لها مشروع مرتبط." tone="emerald">
                <template #icon><FolderKanban class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <FilterToolbar
            title="فلترة العقود"
            description="صفِّ العقود حسب العميل والحالة مع إبقاء مؤشرات الربط بالعروض والمشاريع أمامك."
        >
            <form class="grid gap-4 xl:grid-cols-[1.2fr,0.8fr,0.8fr,auto]" @submit.prevent="applyFilters">
                <div>
                    <label class="app-label" for="search">بحث</label>
                    <input id="search" v-model="filterState.search" type="text" class="app-input" placeholder="رقم العقد أو عنوانه أو عرض السعر أو المشروع" />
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
                        <option v-for="status in contractStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                </div>
                <div class="flex items-end gap-3">
                    <button type="submit" class="app-button">تطبيق</button>
                    <button v-if="hasFilters" type="button" class="app-button-secondary" @click="resetFilters">إعادة ضبط</button>
                </div>
            </form>
        </FilterToolbar>

        <DataTableShell
            title="قائمة العقود"
            :description="`${contracts.total} عقد ضمن نتائج البحث الحالية.`"
        >
            <div
                v-if="contracts.data.length"
                class="space-y-3 md:hidden"
            >
                <MobileEntityCard
                    v-for="contract in contracts.data"
                    :key="`mobile-${contract.id}`"
                    :title="contract.title"
                    :subtitle="contract.contract_number"
                    :badge-label="contract.status_label"
                    :badge-tone="statusTone[contract.status] || 'slate'"
                    :icon="FileSignature"
                >
                    <template #meta>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">العميل</p>
                            <p class="app-mobile-card__meta-value">{{ contract.client_name }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">المشروع</p>
                            <p class="app-mobile-card__meta-value">{{ contract.project_name || 'لم يُنشأ بعد' }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">القيمة</p>
                            <p class="app-mobile-card__meta-value metric-value">{{ formatContractCurrency(contract.total_amount, contract.currency) }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">تاريخ العقد</p>
                            <p class="app-mobile-card__meta-value">{{ formatDate(contract.contract_date) }}</p>
                        </div>
                    </template>

                    <template #footer>
                        <div class="grid grid-cols-3 gap-2 text-center text-xs font-semibold text-slate-600">
                            <div class="rounded-[18px] bg-slate-50 px-2 py-2">دفعات {{ formatNumber(contract.payment_schedules_count) }}</div>
                            <div class="rounded-[18px] bg-slate-50 px-2 py-2">مطالبات {{ formatNumber(contract.claims_count) }}</div>
                            <div class="rounded-[18px] bg-slate-50 px-2 py-2">فواتير {{ formatNumber(contract.invoices_count) }}</div>
                        </div>
                    </template>

                    <template #actions>
                        <Link :href="route('contracts.show', contract.id)" class="app-button-secondary px-3">عرض</Link>
                        <template v-if="canManage">
                            <Link :href="route('contracts.edit', contract.id)" class="app-button-secondary px-3">تعديل</Link>
                            <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyContract(contract)">حذف</button>
                        </template>
                    </template>
                </MobileEntityCard>
            </div>

            <div
                v-if="contracts.data.length"
                class="hidden md:block app-table-scroll"
            >
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>العقد</th>
                            <th>الربط</th>
                            <th>القيمة والمتابعة</th>
                            <th class="text-left">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="contract in contracts.data"
                            :key="contract.id"
                        >
                            <td>
                                <p class="font-bold text-slate-950" dir="ltr">{{ contract.contract_number }}</p>
                                <p class="mt-2 text-sm text-slate-700">{{ contract.title }}</p>
                                <p class="mt-2 text-sm text-slate-500">تاريخ العقد: {{ formatDate(contract.contract_date) }}</p>
                                <div class="mt-3">
                                    <StatusBadge :label="contract.status_label" :tone="statusTone[contract.status] || 'slate'" />
                                </div>
                            </td>
                            <td>
                                <p class="font-semibold text-slate-800">{{ contract.client_name }}</p>
                                <p class="mt-2">عرض السعر: {{ contract.quotation_number || 'غير محدد' }}</p>
                                <p class="mt-2">المشروع: {{ contract.project_name || 'لم يُنشأ بعد' }}</p>
                            </td>
                            <td>
                                <p class="font-semibold text-slate-950">{{ formatContractCurrency(contract.total_amount, contract.currency) }}</p>
                                <p class="mt-2 text-slate-500">{{ contract.currency_label }}</p>
                                <p class="mt-2">دفعات: {{ formatNumber(contract.payment_schedules_count) }}</p>
                                <p class="mt-2">مطالبات: {{ formatNumber(contract.claims_count) }}</p>
                                <p class="mt-2">فواتير: {{ formatNumber(contract.invoices_count) }}</p>
                            </td>
                            <td>
                                <div class="flex justify-start gap-2">
                                    <Link :href="route('contracts.show', contract.id)" class="app-button-secondary px-3 py-2">عرض</Link>
                                    <template v-if="canManage">
                                        <Link :href="route('contracts.edit', contract.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                        <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyContract(contract)">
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
                <EmptyState title="لا توجد عقود بعد" description="ابدأ من عرض سعر مقبول ثم أنشئ أول عقد لتبدأ دورة المطالبات والفواتير والمشروع." />
            </div>
        </DataTableShell>

        <div class="flex justify-end">
            <PaginationLinks :links="contracts.links" />
        </div>
    </div>
</template>
