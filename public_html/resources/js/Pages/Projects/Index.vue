<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import DataTableShell from '@/Components/ui/DataTableShell.vue';
import FilterToolbar from '@/Components/ui/FilterToolbar.vue';
import { formatCurrency, formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CheckCheck, CircleDashed, FolderKanban, Plus, TimerReset } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    projects: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
    clients: {
        type: Array,
        required: true,
    },
    projectTypes: {
        type: Array,
        required: true,
    },
    projectStatuses: {
        type: Array,
        required: true,
    },
});

const filterState = reactive({
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    type: props.filters.type ?? '',
    client_id: props.filters.client_id ?? '',
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const isClientPortal = computed(() => page.props.auth?.user?.role === 'client');
const hasFilters = computed(() => Object.values(filterState).some(Boolean));
const formatProjectCurrency = (value, currency) => formatCurrency(value, currency || 'EGP');

const applyFilters = () => {
    router.get(
        route('projects.index'),
        {
            search: filterState.search || undefined,
            status: filterState.status || undefined,
            type: filterState.type || undefined,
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
    filterState.type = '';
    filterState.client_id = '';
    applyFilters();
};

const destroyProject = (project) => {
    if (!window.confirm(`هل تريد حذف المشروع ${project.name}؟`)) {
        return;
    }

    router.delete(route('projects.destroy', project.id), {
        preserveScroll: true,
    });
};

const statusTone = (status) => ({
    draft: 'slate',
    new: 'sky',
    in_progress: 'teal',
    on_hold: 'amber',
    completed: 'emerald',
    delivered: 'emerald',
    cancelled: 'rose',
}[status] ?? 'slate');
</script>

<template>
    <Head title="المشاريع" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="تنفيذ وتسليم"
            title="المشاريع"
            description="استخدم البحث والفلاتر للوصول إلى المشروع المطلوب، ثم افتح الصفحة لمراجعة المراحل والدفعات والمستندات."
        >
            <template #actions>
                <Link v-if="canManage" :href="route('projects.create')" class="app-button">
                    <Plus class="h-4 w-4" />
                    مشروع جديد
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 xl:grid-cols-4">
            <StatCard label="إجمالي المشاريع" :value="formatNumber(stats.total)" hint="كل المشاريع المسجلة داخل النظام." tone="slate">
                <template #icon><FolderKanban class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="جاري التنفيذ" :value="formatNumber(stats.inProgress)" hint="المشاريع المفتوحة حاليًا." tone="teal">
                <template #icon><CircleDashed class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المشاريع المتأخرة" :value="formatNumber(stats.delayed)" hint="مشاريع تجاوزت التاريخ المتوقع." tone="amber">
                <template #icon><TimerReset class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المكتملة أو المسلّمة" :value="formatNumber(stats.completed)" hint="المشاريع المغلقة بنجاح." tone="sky">
                <template #icon><CheckCheck class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <FilterToolbar
            title="تصفية المشاريع"
            description="حدّد العميل أو النوع أو الحالة لتقليل النتائج وإظهار المشاريع المطلوبة فقط."
        >
            <form class="grid gap-4 xl:grid-cols-[1.3fr,0.8fr,0.8fr,0.8fr,auto]" @submit.prevent="applyFilters">
                <div>
                    <label for="search" class="app-label">بحث</label>
                    <input id="search" v-model="filterState.search" type="text" class="app-input" placeholder="ابحث باسم المشروع أو العميل" />
                </div>

                <div v-if="canManage">
                    <label for="client_id" class="app-label">العميل</label>
                    <select id="client_id" v-model="filterState.client_id" class="app-input">
                        <option value="">كل العملاء</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">
                            {{ client.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <label for="type" class="app-label">النوع</label>
                    <select id="type" v-model="filterState.type" class="app-input">
                        <option value="">كل الأنواع</option>
                        <option v-for="type in projectTypes" :key="type.value" :value="type.value">
                            {{ type.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label for="status" class="app-label">الحالة</label>
                    <select id="status" v-model="filterState.status" class="app-input">
                        <option value="">كل الحالات</option>
                        <option v-for="status in projectStatuses" :key="status.value" :value="status.value">
                            {{ status.label }}
                        </option>
                    </select>
                </div>

                <div class="flex items-end gap-3">
                    <button type="submit" class="app-button">تطبيق</button>
                    <button v-if="hasFilters" type="button" class="app-button-secondary" @click="resetFilters">إعادة ضبط</button>
                </div>
            </form>
        </FilterToolbar>

        <DataTableShell
            title="قائمة المشاريع"
            :description="`${projects.total} مشروع/مشاريع ضمن نتائج البحث الحالية.`"
        >
            <div v-if="projects.data.length" class="space-y-3 md:hidden">
                <article
                    v-for="project in projects.data"
                    :key="`mobile-${project.id}`"
                    class="app-surface p-4"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-[18px] border border-slate-200 bg-slate-50">
                            <img v-if="project.logo_url" :src="project.logo_url" :alt="project.name" class="h-full w-full object-cover" />
                            <span v-else class="text-xs font-bold text-slate-400">بدون شعار</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="truncate text-sm font-black text-slate-950">{{ project.name }}</p>
                                <StatusBadge :label="project.status_label" :tone="statusTone(project.status)" />
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <Link :href="route('projects.show', project.id)" class="app-button-secondary px-3 py-2">عرض</Link>
                                <template v-if="canManage">
                                    <Link :href="route('projects.edit', project.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                    <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyProject(project)">
                                        حذف
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </article>
            </div>

            <div v-if="projects.data.length" class="hidden md:block app-table-scroll">
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>المشروع</th>
                            <th>العميل والحالة</th>
                            <th>المؤشرات المالية</th>
                            <th>التقدم والتسليم</th>
                            <th class="text-left">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="project in projects.data" :key="project.id">
                            <td>
                                <div class="flex items-start gap-4">
                                    <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-[20px] border border-slate-200 bg-slate-50">
                                        <img v-if="project.logo_url" :src="project.logo_url" :alt="project.name" class="h-full w-full object-cover" />
                                        <span v-else class="text-xs font-bold text-slate-400">بدون شعار</span>
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-950">{{ project.name }}</p>
                                        <p class="mt-1 text-sm text-slate-500">{{ project.type_label }}</p>
                                        <p class="mt-2 text-sm text-slate-600">
                                            <template v-if="canManage">
                                                مراحل: {{ formatNumber(project.stages_count) }} | مرفقات: {{ formatNumber(project.attachments_count) }}
                                            </template>
                                            <template v-else>
                                                مراحل: {{ formatNumber(project.stages_count) }} | ملفات الدراسة: {{ formatNumber(project.study_files_count) }}
                                            </template>
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <p class="font-semibold text-slate-800">{{ project.client_name }}</p>
                                <p class="mt-2 text-slate-500">{{ project.currency_label }}</p>
                                <div class="mt-3">
                                    <StatusBadge :label="project.status_label" :tone="statusTone(project.status)" />
                                </div>
                            </td>

                            <td>
                                <template v-if="canManage">
                                    <p>السعر: {{ formatProjectCurrency(project.price, project.currency) }}</p>
                                    <p class="mt-2">التكلفة: {{ formatProjectCurrency(project.cost, project.currency) }}</p>
                                    <p class="mt-2 font-semibold text-emerald-700">الربح: {{ formatProjectCurrency(project.profit, project.currency) }}</p>
                                    <p class="mt-2">النسبة: {{ project.profit_percentage.toFixed(2) }}%</p>
                                </template>
                                <template v-else>
                                    <p>القيمة الأساسية: {{ formatProjectCurrency(project.price, project.currency) }}</p>
                                </template>
                                <p class="mt-2 text-sky-700">التعاقدي: {{ formatProjectCurrency(project.contractual_value, project.currency) }}</p>
                                <p class="mt-2 text-emerald-700">المحصل: {{ formatProjectCurrency(project.collected_total, project.currency) }}</p>
                                <p class="mt-2 text-amber-700">المتبقي: {{ formatProjectCurrency(project.outstanding_total, project.currency) }}</p>
                                <p class="mt-2 text-slate-500">
                                    مطالبات: {{ formatNumber(project.claims_count) }} | فواتير: {{ formatNumber(project.invoices_count) }}
                                    <span v-if="isClientPortal"> | CRs: {{ formatNumber(project.change_requests_count) }}</span>
                                </p>
                            </td>

                            <td>
                                <p>التقدم: {{ project.progress_percentage }}%</p>
                                <p class="mt-2">البدء: {{ formatDate(project.start_date) }}</p>
                                <p class="mt-2">التسليم المتوقع: {{ formatDate(project.expected_delivery_date) }}</p>
                            </td>

                            <td>
                                <div class="flex justify-start gap-2">
                                    <Link :href="route('projects.show', project.id)" class="app-button-secondary px-3 py-2">عرض</Link>
                                    <template v-if="canManage">
                                        <Link :href="route('projects.edit', project.id)" class="app-button-secondary px-3 py-2">تعديل</Link>
                                        <button type="button" class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="destroyProject(project)">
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
                <EmptyState
                    title="لا توجد مشاريع بعد"
                    description="أضف مشروعًا جديدًا وحدد العميل والتواريخ الأساسية لتبدأ المتابعة من نفس الصفحة."
                >
                    <template #actions>
                        <Link v-if="canManage" :href="route('projects.create')" class="app-button">إضافة أول مشروع</Link>
                    </template>
                </EmptyState>
            </div>
        </DataTableShell>

        <div class="flex justify-end">
            <PaginationLinks :links="projects.links" />
        </div>
    </div>
</template>
