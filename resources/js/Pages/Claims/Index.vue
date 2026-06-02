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
import { BadgeDollarSign, Plus, ReceiptText, ShieldCheck } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    claims: Object,
    filters: Object,
    stats: Object,
    clients: Array,
    claimStatuses: Array,
});

const filterState = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    client_id: props.filters.client_id ?? '',
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const hasFilters = computed(() => Object.values(filterState).some(Boolean));

const statusTone = {
    draft: 'slate',
    due: 'sky',
    invoiced: 'indigo',
    partially_paid: 'amber',
    paid: 'emerald',
    overdue: 'rose',
    cancelled: 'slate',
};

const applyFilters = () => {
    router.get(
        route('claims.index'),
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

const destroyClaim = (claim) => {
    if (!window.confirm(`هل تريد حذف المطالبة ${claim.claim_number}؟`)) {
        return;
    }

    router.delete(route('claims.destroy', claim.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="المطالبات" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="الدورة المالية"
            title="المطالبات"
            description="راجع المطالبات حسب علاقتها بالعقود والمشاريع مع إبراز سريع للحالة والاستحقاق وقيمة المطالبة."
        >
            <template #actions>
                <Link v-if="canManage" :href="route('claims.create')" class="app-button">
                    <Plus class="h-4 w-4" />
                    مطالبة جديدة
                </Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <StatCard label="إجمالي المطالبات" :value="formatNumber(stats.total)" hint="كل المطالبات المسجلة داخل النظام." tone="slate">
                <template #icon><BadgeDollarSign class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المسودات" :value="formatNumber(stats.draft)" hint="مطالبات محفوظة دون اعتماد نهائي." tone="amber">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المستحقة" :value="formatNumber(stats.due)" hint="مطالبات جاهزة للتحصيل." tone="sky">
                <template #icon><ShieldCheck class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المدفوعة" :value="formatNumber(stats.paid)" hint="مطالبات تمت تسويتها بالكامل." tone="emerald">
                <template #icon><ShieldCheck class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <FilterToolbar
            title="فلترة المطالبات"
            description="اعرض المطالبات حسب العميل والحالة مع توضيح الربط بالعقد والدفعة والمشروع."
        >
            <form class="grid gap-4 xl:grid-cols-[1.2fr,0.8fr,0.8fr,auto]" @submit.prevent="applyFilters">
                <div>
                    <label class="app-label" for="search">بحث</label>
                    <input id="search" v-model="filterState.search" type="text" class="app-input" placeholder="رقم المطالبة أو العميل أو العقد أو عرض السعر" />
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
                        <option v-for="status in claimStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                </div>
                <div class="flex items-end gap-3">
                    <button type="submit" class="app-button">تطبيق</button>
                    <button v-if="hasFilters" type="button" class="app-button-secondary" @click="resetFilters">إعادة ضبط</button>
                </div>
            </form>
        </FilterToolbar>

        <DataTableShell title="قائمة المطالبات" :description="`${claims.total} مطالبة ضمن نتائج البحث الحالية.`">
            <div v-if="claims.data.length" class="space-y-3 md:hidden">
                <MobileEntityCard
                    v-for="claim in claims.data"
                    :key="`mobile-${claim.id}`"
                    :title="claim.title"
                    :subtitle="claim.claim_number"
                    :badge-label="claim.status_label"
                    :badge-tone="statusTone[claim.status] || 'slate'"
                    :icon="BadgeDollarSign"
                >
                    <template #meta>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">العميل</p>
                            <p class="app-mobile-card__meta-value">{{ claim.client_name }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">المشروع</p>
                            <p class="app-mobile-card__meta-value">{{ claim.project_name || 'بدون مشروع' }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">الإجمالي</p>
                            <p class="app-mobile-card__meta-value metric-value">{{ formatCurrency(claim.total, claim.currency) }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">الاستحقاق</p>
                            <p class="app-mobile-card__meta-value">{{ formatDate(claim.due_date) }}</p>
                        </div>
                    </template>

                    <template #footer>
                        <div class="space-y-1 text-xs leading-6 text-slate-500">
                            <p>العقد: {{ claim.contract_number || 'غير محدد' }}</p>
                            <p>الدفعة: {{ claim.schedule_title || 'غير محددة' }}</p>
                        </div>
                    </template>

                    <template #actions>
                        <Link :href="route('claims.show', claim.id)" class="app-button-secondary px-3">عرض</Link>
                        <template v-if="canManage">
                            <Link :href="route('claims.edit', claim.id)" class="app-button-secondary px-3">تعديل</Link>
                            <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyClaim(claim)">حذف</button>
                        </template>
                    </template>
                </MobileEntityCard>
            </div>

            <div v-if="claims.data.length" class="hidden md:block app-table-scroll">
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>المطالبة</th>
                            <th>الربط</th>
                            <th>التواريخ والقيمة</th>
                            <th class="text-left">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="claim in claims.data" :key="claim.id">
                            <td>
                                <p class="font-bold text-slate-950" dir="ltr">{{ claim.claim_number }}</p>
                                <p class="mt-2 text-sm text-slate-700">{{ claim.title }}</p>
                                <div class="mt-3">
                                    <StatusBadge :label="claim.status_label" :tone="statusTone[claim.status] || 'slate'" />
                                </div>
                            </td>
                            <td>
                                <p class="font-semibold text-slate-800">{{ claim.client_name }}</p>
                                <p class="mt-2">عرض السعر: {{ claim.quotation_number || 'غير محدد' }}</p>
                                <p class="mt-2">العقد: {{ claim.contract_number || 'غير محدد' }}</p>
                                <p class="mt-2">الدفعة: {{ claim.schedule_title || 'غير محددة' }}</p>
                                <p class="mt-2">المشروع: {{ claim.project_name || 'بدون مشروع' }}</p>
                            </td>
                            <td>
                                <p>الإصدار: {{ formatDate(claim.issue_date) }}</p>
                                <p class="mt-2">الاستحقاق: {{ formatDate(claim.due_date) }}</p>
                                <p class="mt-2 font-semibold text-slate-950">{{ formatCurrency(claim.total, claim.currency) }}</p>
                                <p class="mt-2 text-slate-500">{{ claim.currency_label }}</p>
                            </td>
                            <td>
                                <div class="flex justify-start gap-2">
                                    <Link :href="route('claims.show', claim.id)" class="app-button-secondary px-3 py-2">عرض</Link>
                                    <template v-if="canManage">
                                        <Link :href="route('claims.edit', claim.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                        <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyClaim(claim)">حذف</button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد مطالبات بعد" description="ستظهر هنا المطالبات اليدوية والتلقائية الناتجة عن العقود والمشاريع." />
            </div>
        </DataTableShell>

        <div class="flex justify-end">
            <PaginationLinks :links="claims.links" />
        </div>
    </div>
</template>
