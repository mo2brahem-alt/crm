<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import MobileEntityCard from '@/Components/ui/MobileEntityCard.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { FileText, Plus, ReceiptText, TrendingUp, WalletCards } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    changeRequests: Object,
    filters: Object,
    stats: Object,
    clients: Array,
    changeRequestStatuses: Array,
    executionContexts: Array,
});

const filterState = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    execution_context: props.filters.execution_context ?? '',
    client_id: props.filters.client_id ?? '',
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const hasFilters = computed(() => Object.values(filterState).some(Boolean));

const statusTone = {
    draft: 'slate',
    new: 'sky',
    under_review: 'amber',
    awaiting_pricing: 'amber',
    priced: 'sky',
    sent: 'sky',
    approved: 'emerald',
    rejected: 'rose',
    in_progress: 'teal',
    completed: 'emerald',
    invoiced: 'teal',
    closed: 'slate',
    cancelled: 'rose',
};

const contextTone = {
    during_execution: 'teal',
    after_delivery: 'amber',
    after_closure: 'rose',
};

const applyFilters = () => {
    router.get(
        route('change-requests.index'),
        {
            search: filterState.search || undefined,
            status: filterState.status || undefined,
            execution_context: filterState.execution_context || undefined,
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
    filterState.execution_context = '';
    filterState.client_id = '';
    applyFilters();
};

const destroyChangeRequest = (changeRequest) => {
    if (!window.confirm(`هل تريد حذف طلب التغيير ${changeRequest.cr_number}؟`)) {
        return;
    }

    router.delete(route('change-requests.destroy', changeRequest.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="طلبات التغيير" />

    <div class="space-y-8">
        <PageHeader eyebrow="إدارة التغييرات" title="طلبات التغيير" description="أنشئ طلب تغيير واربطه بالمشروع، ثم استخدم الفلاتر لمراجعة الحالة والسياق والمستندات المرتبطة به.">
            <template #actions>
                <Link v-if="canManage" :href="route('change-requests.create')" class="app-button">
                    <Plus class="h-4 w-4" />
                    طلب تغيير جديد
                </Link>
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <StatCard label="إجمالي الطلبات" :value="formatNumber(stats.total)" hint="كل طلبات التغيير المسجلة على المشاريع." tone="slate">
                <template #icon><FileText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="الطلبات المعتمدة" :value="formatNumber(stats.approved)" hint="طلبات جاهزة للبدء أو الفوترة حسب مرحلتها الحالية." tone="teal">
                <template #icon><TrendingUp class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="بعد التسليم" :value="formatNumber(stats.afterDelivery)" hint="طلبات أضيفت بعد اكتمال أو تسليم المشروع." tone="amber">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="بعد الإغلاق" :value="formatNumber(stats.afterClosure)" hint="طلبات لاحقة على مشاريع أغلقت إداريًا." tone="rose">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <section class="app-surface p-6">
            <form class="grid gap-4 xl:grid-cols-[1.2fr,0.8fr,0.8fr,0.8fr,auto]" @submit.prevent="applyFilters">
                <div>
                    <label class="app-label" for="search">بحث</label>
                    <input id="search" v-model="filterState.search" type="text" class="app-input" placeholder="رقم CR أو العنوان أو المشروع أو العميل" />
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
                        <option v-for="status in changeRequestStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                </div>
                <div>
                    <label class="app-label" for="execution_context">السياق</label>
                    <select id="execution_context" v-model="filterState.execution_context" class="app-input">
                        <option value="">كل السياقات</option>
                        <option v-for="context in executionContexts" :key="context.value" :value="context.value">{{ context.label }}</option>
                    </select>
                </div>
                <div class="flex items-end gap-3">
                    <button type="submit" class="app-button">تطبيق</button>
                    <button v-if="hasFilters" type="button" class="app-button-secondary" @click="resetFilters">إعادة ضبط</button>
                </div>
            </form>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">قائمة طلبات التغيير</h2>
                <p class="mt-1 text-sm text-slate-600">{{ changeRequests.total }} طلب ضمن نتائج البحث الحالية.</p>
            </div>

            <div v-if="changeRequests.data.length" class="space-y-3 p-4 md:hidden">
                <MobileEntityCard
                    v-for="changeRequest in changeRequests.data"
                    :key="`mobile-${changeRequest.id}`"
                    :title="changeRequest.title"
                    :subtitle="changeRequest.cr_number"
                    :badge-label="changeRequest.status_label"
                    :badge-tone="statusTone[changeRequest.status] || 'slate'"
                    :icon="FileText"
                >
                    <template #meta>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">المشروع</p>
                            <p class="app-mobile-card__meta-value">{{ changeRequest.project_name }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">العميل</p>
                            <p class="app-mobile-card__meta-value">{{ changeRequest.client_name }}</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">التقدم</p>
                            <p class="app-mobile-card__meta-value">{{ changeRequest.progress_percentage }}%</p>
                        </div>
                        <div class="app-mobile-card__meta-item">
                            <p class="app-mobile-card__meta-label">التاريخ</p>
                            <p class="app-mobile-card__meta-value">{{ formatDate(changeRequest.request_date) }}</p>
                        </div>
                    </template>

                    <template #footer>
                        <div class="space-y-3">
                            <div>
                                <div class="mb-2 flex items-center justify-between gap-3 text-xs font-semibold text-slate-500">
                                    <span>إنجاز العمل</span>
                                    <span dir="ltr">{{ changeRequest.progress_percentage }}%</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-400 transition-all duration-500" :style="{ width: `${changeRequest.progress_percentage}%` }" />
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <StatusBadge :label="changeRequest.execution_context_label" :tone="contextTone[changeRequest.execution_context] || 'slate'" />
                                <StatusBadge v-if="changeRequest.project_current_status_label" :label="`الحالي: ${changeRequest.project_current_status_label}`" tone="slate" />
                            </div>

                            <div class="space-y-1 text-xs leading-6 text-slate-500">
                                <p>القيمة: {{ formatCurrency(changeRequest.selling_price, changeRequest.currency) }}</p>
                                <template v-if="canManage">
                                    <p>التكلفة: {{ formatCurrency(changeRequest.cost, changeRequest.currency) }}</p>
                                    <p class="font-semibold text-emerald-700">الربح: {{ formatCurrency(changeRequest.profit, changeRequest.currency) }}</p>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template #actions>
                        <Link :href="route('change-requests.show', changeRequest.id)" class="app-button-secondary px-3">عرض</Link>
                        <template v-if="canManage">
                            <Link :href="route('change-requests.edit', changeRequest.id)" class="app-button-secondary px-3">تعديل</Link>
                            <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyChangeRequest(changeRequest)">حذف</button>
                        </template>
                    </template>
                </MobileEntityCard>
            </div>

            <div v-if="changeRequests.data.length" class="hidden md:block app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">طلب التغيير</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المشروع والسياق</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">التقدم</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المؤشرات المالية</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold tracking-[0.18em] text-slate-500">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="changeRequest in changeRequests.data" :key="changeRequest.id" class="align-top">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900" dir="ltr">{{ changeRequest.cr_number }}</p>
                                <p class="mt-2 font-semibold text-slate-800">{{ changeRequest.title }}</p>
                                <p class="mt-2 text-sm text-slate-500">النوع: {{ changeRequest.request_type_label }}</p>
                                <p class="mt-2 text-sm text-slate-500">التاريخ: {{ formatDate(changeRequest.request_date) }}</p>
                                <div class="mt-3">
                                    <StatusBadge :label="changeRequest.status_label" :tone="statusTone[changeRequest.status] || 'slate'" />
                                </div>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p class="font-semibold text-slate-900">{{ changeRequest.project_name }}</p>
                                <p class="mt-2">{{ changeRequest.client_name }}</p>
                                <p class="mt-2">الحالة عند الإنشاء: {{ changeRequest.project_status_at_creation_label }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <StatusBadge :label="changeRequest.execution_context_label" :tone="contextTone[changeRequest.execution_context] || 'slate'" />
                                    <StatusBadge v-if="changeRequest.project_current_status_label" :label="`الحالي: ${changeRequest.project_current_status_label}`" tone="slate" />
                                </div>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <div class="flex items-center justify-between gap-3 text-xs font-semibold text-slate-500">
                                    <span>إنجاز العمل</span>
                                    <span dir="ltr">{{ changeRequest.progress_percentage }}%</span>
                                </div>
                                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-400 transition-all duration-500" :style="{ width: `${changeRequest.progress_percentage}%` }" />
                                </div>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-600">
                                <p>القيمة: {{ formatCurrency(changeRequest.selling_price, changeRequest.currency) }}</p>
                                <template v-if="canManage">
                                    <p class="mt-2">التكلفة: {{ formatCurrency(changeRequest.cost, changeRequest.currency) }}</p>
                                    <p class="mt-2 font-semibold text-emerald-700">الربح: {{ formatCurrency(changeRequest.profit, changeRequest.currency) }}</p>
                                </template>
                            </td>
                            <td class="px-6 py-5">
                                <div class="flex justify-start gap-2">
                                    <Link :href="route('change-requests.show', changeRequest.id)" class="app-button-secondary px-3 py-2">عرض</Link>
                                    <template v-if="canManage">
                                        <Link :href="route('change-requests.edit', changeRequest.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                        <button type="button" class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyChangeRequest(changeRequest)">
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
                <EmptyState title="لا توجد طلبات تغيير بعد" description="أضف طلب تغيير وحدد المشروع والحالة والسياق حتى تبدأ المتابعة من هذه الصفحة.">
                    <template #actions>
                        <Link v-if="canManage" :href="route('change-requests.create')" class="app-button">إضافة أول طلب</Link>
                    </template>
                </EmptyState>
            </div>
        </section>

        <div class="flex justify-end">
            <PaginationLinks :links="changeRequests.links" />
        </div>
    </div>
</template>
