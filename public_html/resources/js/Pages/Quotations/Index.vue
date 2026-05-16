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
import { FileSignature, FileText, Plus, SendHorizontal, ShieldCheck } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    quotations: Object,
    filters: Object,
    stats: Object,
    clients: Array,
    quotationStatuses: Array,
});

const filterState = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    client_id: props.filters.client_id ?? '',
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const hasFilters = computed(() => Object.values(filterState).some(Boolean));
const formatQuotationCurrency = (value, currency) => formatCurrency(value, currency || 'EGP');

const statusTone = {
    draft: 'slate',
    sent: 'sky',
    accepted: 'emerald',
    rejected: 'rose',
    expired: 'amber',
};

const applyFilters = () => {
    router.get(
        route('quotations.index'),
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

const destroyQuotation = (quotation) => {
    if (!window.confirm(`هل تريد حذف عرض السعر ${quotation.quotation_number}؟`)) {
        return;
    }

    router.delete(route('quotations.destroy', quotation.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="عروض الأسعار" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="المستندات التجارية"
            title="عروض الأسعار"
            description="أنشئ عرض سعر جديدًا أو استخدم البحث والحالة للوصول إلى العروض وربطها بالعقود المعتمدة."
        >
            <template #actions>
                <Link
                    v-if="canManage"
                    :href="route('quotations.create')"
                    class="app-button"
                >
                    <Plus class="h-4 w-4" />
                    عرض جديد
                </Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <StatCard
                label="إجمالي العروض"
                :value="formatNumber(stats.total)"
                hint="كل عروض الأسعار المسجلة داخل النظام."
                tone="slate"
            >
                <template #icon><FileText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard
                label="العروض المقبولة"
                :value="formatNumber(stats.accepted)"
                hint="العروض التي تحولت إلى موافقة من العميل."
                tone="teal"
            >
                <template #icon><ShieldCheck class="h-5 w-5" /></template>
            </StatCard>
            <StatCard
                label="العروض المنتهية"
                :value="formatNumber(stats.expired)"
                hint="عروض تجاوزت تاريخ الصلاحية الحالي."
                tone="amber"
            >
                <template #icon><SendHorizontal class="h-5 w-5" /></template>
            </StatCard>
            <StatCard
                label="عروض CR"
                :value="formatNumber(stats.changeRequests)"
                hint="عروض أسعار مرتبطة بطلبات تغيير."
                tone="sky"
            >
                <template #icon><FileSignature class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <FilterToolbar
            title="فلترة عروض الأسعار"
            description="ابحث بالرقم أو العميل أو المشروع، ثم صفِّ النتائج بالحالة للوصول السريع إلى العرض المطلوب."
        >
            <form
                class="grid gap-4 xl:grid-cols-[1.2fr,0.8fr,0.8fr,auto]"
                @submit.prevent="applyFilters"
            >
                <div>
                    <label
                        class="app-label"
                        for="search"
                    >
                        بحث
                    </label>
                    <input
                        id="search"
                        v-model="filterState.search"
                        type="text"
                        class="app-input"
                        placeholder="رقم العرض أو العميل أو المشروع أو CR"
                    />
                </div>
                <div>
                    <label
                        class="app-label"
                        for="client_id"
                    >
                        العميل
                    </label>
                    <select
                        id="client_id"
                        v-model="filterState.client_id"
                        class="app-input"
                    >
                        <option value="">كل العملاء</option>
                        <option
                            v-for="client in clients"
                            :key="client.id"
                            :value="client.id"
                        >
                            {{ client.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label
                        class="app-label"
                        for="status"
                    >
                        الحالة
                    </label>
                    <select
                        id="status"
                        v-model="filterState.status"
                        class="app-input"
                    >
                        <option value="">كل الحالات</option>
                        <option
                            v-for="status in quotationStatuses"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </option>
                    </select>
                </div>
                <div class="flex items-end gap-3">
                    <button
                        type="submit"
                        class="app-button"
                    >
                        تطبيق
                    </button>
                    <button
                        v-if="hasFilters"
                        type="button"
                        class="app-button-secondary"
                        @click="resetFilters"
                    >
                        إعادة ضبط
                    </button>
                </div>
            </form>
        </FilterToolbar>

        <DataTableShell
            title="قائمة عروض الأسعار"
            :description="`${quotations.total} عرض ضمن نتائج البحث الحالية.`"
            mobile-scroll-hint="مرر أفقيًا في نسخة الديسكتوب المصغرة إذا احتجت كل الأعمدة."
        >
            <div
                v-if="quotations.data.length"
                class="space-y-3 md:hidden"
            >
                <MobileEntityCard
                    v-for="quotation in quotations.data"
                    :key="`mobile-${quotation.id}`"
                    :title="quotation.title"
                    :subtitle="quotation.quotation_number"
                    :badge-label="quotation.status_label"
                    :badge-tone="statusTone[quotation.status] || 'slate'"
                    :icon="FileText"
                >
                    <template #meta>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">العميل</p>
                            <p class="app-mobile-card__meta-value">{{ quotation.client_name }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">المشروع</p>
                            <p class="app-mobile-card__meta-value">{{ quotation.project_name || 'بدون مشروع مرتبط' }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">الإجمالي</p>
                            <p class="app-mobile-card__meta-value metric-value">{{ formatQuotationCurrency(quotation.total, quotation.currency) }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">الصلاحية</p>
                            <p class="app-mobile-card__meta-value">{{ formatDate(quotation.valid_until) }}</p>
                        </div>
                    </template>

                    <template #footer>
                        <div class="space-y-1 text-xs leading-6 text-slate-500">
                            <p v-if="quotation.change_request_number">CR: {{ quotation.change_request_number }}</p>
                            <p>العقود المرتبطة: {{ formatNumber(quotation.contracts_count) }}</p>
                        </div>
                    </template>

                    <template #actions>
                        <Link
                            :href="route('quotations.show', quotation.id)"
                            class="app-button-secondary px-3"
                        >
                            عرض
                        </Link>
                        <template v-if="canManage">
                            <Link
                                :href="route('quotations.edit', quotation.id)"
                                class="app-button-secondary px-3"
                            >
                                تعديل
                            </Link>
                            <button
                                type="button"
                                class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                @click="destroyQuotation(quotation)"
                            >
                                حذف
                            </button>
                        </template>
                    </template>
                </MobileEntityCard>
            </div>

            <div
                v-if="quotations.data.length"
                class="hidden md:block app-table-scroll"
            >
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>المستند</th>
                            <th>العميل والمشروع</th>
                            <th>التواريخ والإجمالي</th>
                            <th class="text-left">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="quotation in quotations.data"
                            :key="quotation.id"
                        >
                            <td>
                                <p
                                    class="font-bold text-slate-900"
                                    dir="ltr"
                                >
                                    {{ quotation.quotation_number }}
                                </p>
                                <p class="mt-2 text-sm text-slate-700">{{ quotation.title }}</p>
                                <p
                                    v-if="quotation.change_request_number"
                                    class="mt-2 text-sm text-slate-500"
                                >
                                    CR: {{ quotation.change_request_number }}
                                </p>
                                <div class="mt-3">
                                    <StatusBadge
                                        :label="quotation.status_label"
                                        :tone="statusTone[quotation.status] || 'slate'"
                                    />
                                </div>
                            </td>
                            <td class="text-sm text-slate-600">
                                <p class="font-semibold text-slate-800">{{ quotation.client_name }}</p>
                                <p class="mt-2">{{ quotation.project_name || 'بدون مشروع مرتبط' }}</p>
                                <div class="mt-3 flex items-center gap-2 text-slate-500">
                                    <FileSignature class="h-4 w-4" />
                                    <template v-if="quotation.primary_contract">
                                        <Link
                                            :href="quotation.primary_contract.show_url"
                                            class="font-semibold text-slate-700 underline-offset-4 hover:underline"
                                            dir="ltr"
                                        >
                                            {{ quotation.primary_contract.contract_number }}
                                        </Link>
                                        <span>• {{ quotation.primary_contract.status_label }}</span>
                                    </template>
                                    <span v-else-if="quotation.status === 'accepted'">جاهز لإنشاء عقد</span>
                                    <span v-else>لا يوجد عقد مرتبط</span>
                                </div>
                            </td>
                            <td class="text-sm text-slate-600">
                                <p>الإصدار: {{ formatDate(quotation.issue_date) }}</p>
                                <p class="mt-2">الصلاحية: {{ formatDate(quotation.valid_until) }}</p>
                                <p class="mt-2 font-semibold text-slate-900">{{ formatQuotationCurrency(quotation.total, quotation.currency) }}</p>
                                <p class="mt-2 text-slate-500">{{ quotation.currency_label }}</p>
                                <p class="mt-2 text-slate-500">العقود المرتبطة: {{ formatNumber(quotation.contracts_count) }}</p>
                            </td>
                            <td>
                                <div class="flex justify-start gap-2">
                                    <Link
                                        :href="route('quotations.show', quotation.id)"
                                        class="app-button-secondary px-3 py-2"
                                    >
                                        عرض
                                    </Link>
                                    <template v-if="canManage">
                                        <Link
                                            :href="route('quotations.edit', quotation.id)"
                                            class="app-button-secondary px-3 py-2"
                                        >
                                            تعديل
                                        </Link>
                                        <button
                                            type="button"
                                            class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                            @click="destroyQuotation(quotation)"
                                        >
                                            حذف
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-else
                class="px-6 py-10"
            >
                <EmptyState
                    title="لا توجد عروض أسعار بعد"
                    description="أضف أول عرض سعر وحدد العميل وتواريخ الإصدار والصلاحية قبل إرسال المستند."
                />
            </div>
        </DataTableShell>

        <div class="flex justify-end">
            <PaginationLinks :links="quotations.links" />
        </div>
    </div>
</template>
