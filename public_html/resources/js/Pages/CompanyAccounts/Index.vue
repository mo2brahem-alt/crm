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
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, CreditCard, WalletCards } from 'lucide-vue-next';
import { reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    accounts: Object,
    filters: Object,
    stats: Object,
    accountStatuses: Array,
    currencies: Array,
});

const filters = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    currency: props.filters.currency ?? '',
});

const applyFilters = () => {
    router.get(route('company-accounts.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const toneByStatus = {
    active: 'emerald',
    suspended: 'amber',
    closed: 'slate',
};
</script>

<template>
    <Head title="حسابات الشركة" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="حسابات الشركة"
            title="حسابات الشركة"
            description="أضف حسابات التحصيل، ثم استخدم البحث والحالة أو العملة للوصول السريع إلى الحساب المطلوب."
        >
            <template #actions>
                <Link :href="route('company-accounts.create')" class="app-button">
                    <WalletCards class="h-4 w-4" />
                    إضافة حساب
                </Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <StatCard label="إجمالي الحسابات" :value="stats.total" hint="عدد حسابات الشركة المسجلة في النظام." tone="slate">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الحسابات النشطة" :value="stats.active" hint="الحسابات المتاحة للاستخدام في المطالبات والتحصيل." tone="teal">
                <template #icon><CreditCard class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الحسابات الموقوفة" :value="stats.suspended" hint="الحسابات الموقوفة مؤقتًا عن الاستخدام." tone="amber">
                <template #icon><Building2 class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الحسابات المغلقة" :value="stats.closed" hint="الحسابات المغلقة والمحجوبة من الاستخدام الجديد." tone="slate">
                <template #icon><Building2 class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <FilterToolbar
            title="فلترة الحسابات"
            description="ابحث حسب الاسم أو المستفيد أو العملة أو الحالة للوصول السريع إلى الحساب المطلوب."
        >
            <div class="grid gap-4 md:grid-cols-4">
                <input v-model="filters.search" type="text" class="app-input md:col-span-2" placeholder="ابحث بالاسم أو المستفيد أو رقم الحساب" @keyup.enter="applyFilters" />

                <select v-model="filters.status" class="app-input" @change="applyFilters">
                    <option value="">كل الحالات</option>
                    <option v-for="status in accountStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>

                <select v-model="filters.currency" class="app-input" @change="applyFilters">
                    <option value="">كل العملات</option>
                    <option v-for="currency in currencies" :key="currency.value" :value="currency.value">{{ currency.label }}</option>
                </select>
            </div>
        </FilterToolbar>

        <DataTableShell
            v-if="accounts.data.length"
            title="قائمة حسابات الشركة"
            :description="`${accounts.total} حساب ضمن نتائج الفلاتر الحالية.`"
        >
            <div class="space-y-3 md:hidden">
                <MobileEntityCard
                    v-for="account in accounts.data"
                    :key="`mobile-${account.id}`"
                    :title="account.name"
                    :subtitle="account.account_type_label"
                    :badge-label="account.status_label"
                    :badge-tone="toneByStatus[account.status] || 'slate'"
                    :icon="WalletCards"
                >
                    <template #meta>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">المستفيد</p>
                            <p class="app-mobile-card__meta-value">{{ account.beneficiary_name }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">العملة</p>
                            <p class="app-mobile-card__meta-value">{{ account.currency_label }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">الرصيد الحالي</p>
                            <p class="app-mobile-card__meta-value metric-value">{{ formatCurrency(account.current_balance, account.currency) }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">آخر حركة</p>
                            <p class="app-mobile-card__meta-value">{{ formatDate(account.last_transaction_date) }}</p>
                        </div>
                    </template>

                    <template #footer>
                        <div class="grid grid-cols-3 gap-2 text-center text-xs font-semibold text-slate-600">
                            <div class="rounded-[18px] bg-slate-50 px-2 py-2">الحركات {{ account.transactions_count }}</div>
                            <div class="rounded-[18px] bg-slate-50 px-2 py-2">المطالبات {{ account.claims_count }}</div>
                            <div class="rounded-[18px] bg-slate-50 px-2 py-2">الإيصالات {{ account.receipts_count }}</div>
                        </div>
                    </template>

                    <template #actions>
                        <Link :href="account.show_url" class="app-button-secondary px-3">عرض</Link>
                        <Link :href="account.edit_url" class="app-button-secondary px-3">تعديل</Link>
                    </template>
                </MobileEntityCard>
            </div>

            <div class="hidden md:block app-table-scroll">
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>الحساب</th>
                            <th>العملة</th>
                            <th>الرصيد الحالي</th>
                            <th>الحركة</th>
                            <th>الحالة</th>
                            <th>آخر حركة</th>
                            <th />
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="account in accounts.data" :key="account.id">
                            <td>
                                <p class="font-bold text-slate-950">{{ account.name }}</p>
                                <p class="mt-2 text-sm text-slate-600">{{ account.account_type_label }} - {{ account.beneficiary_name }}</p>
                                <p v-if="account.bank_name" class="mt-1 text-xs text-slate-500">{{ account.bank_name }}</p>
                            </td>
                            <td>{{ account.currency_label }}</td>
                            <td class="font-semibold text-slate-950">{{ formatCurrency(account.current_balance, account.currency) }}</td>
                            <td>
                                <p>الحركات: {{ account.transactions_count }}</p>
                                <p class="mt-1">المطالبات: {{ account.claims_count }}</p>
                                <p class="mt-1">الإيصالات: {{ account.receipts_count }}</p>
                            </td>
                            <td>
                                <StatusBadge :label="account.status_label" :tone="toneByStatus[account.status] || 'slate'" />
                            </td>
                            <td>{{ formatDate(account.last_transaction_date) }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <Link :href="account.show_url" class="app-button-secondary">عرض</Link>
                                    <Link :href="account.edit_url" class="app-button-secondary">تعديل</Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </DataTableShell>

        <EmptyState
            v-else
            title="لا توجد حسابات شركة بعد"
            description="أنشئ أول حساب شركة ليظهر في المطالبات والإيصالات وكشف الحركة."
        />

        <PaginationLinks v-if="accounts.links?.length" :links="accounts.links" />
    </div>
</template>
