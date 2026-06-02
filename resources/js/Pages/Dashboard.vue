<script setup>
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import ClaimsCollectionsChart from '@/Components/Dashboard/charts/ClaimsCollectionsChart.vue';
import BusinessTrendChart from '@/Components/Dashboard/charts/BusinessTrendChart.vue';
import FinancialOverviewChart from '@/Components/Dashboard/charts/FinancialOverviewChart.vue';
import InvoicesStatusChart from '@/Components/Dashboard/charts/InvoicesStatusChart.vue';
import ProjectsStatusChart from '@/Components/Dashboard/charts/ProjectsStatusChart.vue';
import SalesPipelineChart from '@/Components/Dashboard/charts/SalesPipelineChart.vue';
import KpiCard from '@/Components/Dashboard/KpiCard.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { useDashboardView } from '@/composables/useDashboardView';
import { formatCurrency, formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, TrendingUp } from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    dashboardFinancials: {
        type: Object,
        required: true,
    },
    charts: {
        type: Object,
        required: true,
    },
    recentProjects: {
        type: Array,
        required: true,
    },
    nearDeliveryProjects: {
        type: Array,
        required: true,
    },
    period: {
        type: Object,
        required: true,
    },
    periodOptions: {
        type: Array,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    clientPortal: {
        type: Object,
        default: null,
    },
});

const {
    isRefreshing,
    kpis,
    quickActions,
    projectStatusTone,
    selectedPeriodValue,
    periodSummary,
    refreshDashboard,
    visitChartRoute,
} = useDashboardView(props);

const page = usePage();
const canCreateProject = computed(() => page.props.auth?.user?.role !== 'client');
</script>

<template>
    <Head title="لوحة التحكم" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="تحليلات الأعمال"
            title="لوحة الرسوم البيانية الذكية"
            description="اختر الفترة الزمنية من أعلى اليمين، ثم اضغط على أي بطاقة أو رسم بياني لفتح التفاصيل المرتبطة بها مباشرة."
        >
            <template #actions>
                <Link
                    v-if="canCreateProject"
                    :href="route('projects.create')"
                    class="app-button"
                >
                    <ArrowLeft class="h-4 w-4" />
                    مشروع جديد
                </Link>
            </template>
        </PageHeader>

        <section class="app-surface overflow-hidden">
            <div class="grid gap-6 p-6 sm:p-7 xl:grid-cols-[1.3fr,0.95fr]">
                <div>
                    <span class="app-soft-badge">
                        نظرة تنفيذية مباشرة
                    </span>

                    <h2 class="mt-4 text-2xl font-black tracking-tight text-slate-950 sm:text-3xl">
                        الصورة العامة للأعمال خلال {{ period.label }}
                    </h2>

                    <p class="mt-3 max-w-3xl text-sm leading-7 text-slate-600">
                        استخدم هذه اللوحة لمراجعة الأداء العام بسرعة، ثم انتقل إلى المشاريع أو العقود أو الفواتير مباشرة من البطاقات والرسوم.
                    </p>

                </div>

                <div class="rounded-[32px] border border-white/35 bg-[linear-gradient(145deg,#0f766e_0%,#14b8a6_48%,#06b6d4_100%)] p-6 text-white shadow-[0_32px_90px_-48px_rgba(8,145,178,0.7)]">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold tracking-[0.22em] text-white/80">
                                الفترة الحالية
                            </p>
                            <h3 class="mt-3 text-2xl font-black">
                                {{ period.label }}
                            </h3>
                            <p class="mt-2 text-sm text-white/85">
                                {{ periodSummary }}
                            </p>
                        </div>

                        <div class="rounded-2xl border border-white/30 bg-white/15 p-3 text-white shadow-lg shadow-cyan-900/20">
                            <TrendingUp class="h-5 w-5" />
                        </div>
                    </div>

                    <div class="mt-6 flex gap-2 overflow-x-auto pb-1 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        <button
                            v-for="option in periodOptions"
                            :key="option.value"
                            type="button"
                            class="rounded-2xl px-4 py-2 text-sm font-semibold transition"
                            :class="option.value === selectedPeriodValue
                                ? 'bg-white text-teal-700 shadow-[0_12px_30px_-18px_rgba(255,255,255,0.9)]'
                                : 'border border-white/20 bg-white/12 text-white hover:bg-white/20'"
                            :disabled="isRefreshing"
                            @click="refreshDashboard(option.value)"
                        >
                            {{ option.label }}
                        </button>
                    </div>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2">
                        <Link
                            v-for="item in quickActions"
                            :key="item.title"
                            :href="item.href"
                            class="min-h-[108px] rounded-[24px] border border-white/20 bg-slate-950/18 px-4 py-4 backdrop-blur-sm transition hover:bg-slate-950/24"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold">
                                        {{ item.title }}
                                    </p>
                                    <p class="mt-1 text-sm leading-6 text-slate-300">
                                        {{ item.description }}
                                    </p>
                                </div>
                                <span class="text-sm font-semibold text-white">
                                    {{ item.label }}
                                </span>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <div
            class="grid grid-cols-2 gap-4 xl:grid-cols-5"
            :class="{ 'opacity-80 transition': isRefreshing }"
        >
            <KpiCard
                v-for="item in kpis"
                :key="item.label"
                :label="item.label"
                :value="item.value"
                :context="item.context"
                :tone="item.tone"
            >
                <template #icon>
                    <component
                        :is="item.icon"
                        class="h-5 w-5"
                    />
                </template>
            </KpiCard>
        </div>

        <section v-if="clientPortal" class="app-surface p-6 sm:p-7">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold tracking-[0.2em] text-teal-700">
                        بوابة العميل
                    </p>
                    <h3 class="mt-3 text-xl font-black text-slate-950">
                        ملخص مشاريعك ومستنداتك
                    </h3>
                    <p class="mt-2 text-sm text-slate-600">
                        راجع آخر المشاريع والمستندات والاستحقاقات، ثم اضغط على أي عنصر لفتح التفاصيل المرتبطة به.
                    </p>
                </div>
                <span class="app-soft-badge">
                    {{ clientPortal.client.company_name || clientPortal.client.name }}
                </span>
            </div>

            <div class="mt-6 grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
                        <article class="rounded-[26px] border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">المشاريع</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(clientPortal.summary.projects_count) }}</p>
                        </article>
                        <article class="rounded-[26px] border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">الجارية</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(clientPortal.summary.active_projects_count) }}</p>
                        </article>
                        <article class="rounded-[26px] border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">المكتملة</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(clientPortal.summary.completed_projects_count) }}</p>
                        </article>
                        <article class="rounded-[26px] border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-sm font-semibold text-slate-600">العقود</p>
                            <p class="mt-2 text-2xl font-black text-slate-900">{{ formatNumber(clientPortal.summary.contracts_count) }}</p>
                        </article>
                    </div>

                    <div class="rounded-[30px] border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h4 class="text-base font-bold text-slate-900">الإجماليات حسب العملة</h4>
                            <span class="text-sm font-semibold text-slate-500">{{ clientPortal.financial_totals_by_currency.length }} عملة</span>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <article
                                v-for="bucket in clientPortal.financial_totals_by_currency"
                                :key="bucket.currency"
                                class="rounded-[24px] border border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-700"
                            >
                                <p class="font-bold text-slate-900">{{ bucket.currency_label }}</p>
                                <p class="mt-2">التعاقدي: <span class="font-semibold">{{ formatCurrency(bucket.contractual_total, bucket.currency) }}</span></p>
                                <p class="mt-1 text-emerald-700">المحصل: <span class="font-semibold">{{ formatCurrency(bucket.collected_total, bucket.currency) }}</span></p>
                                <p class="mt-1 text-amber-700">المتبقي: <span class="font-semibold">{{ formatCurrency(bucket.outstanding_total, bucket.currency) }}</span></p>
                            </article>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-[30px] border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between gap-3">
                            <h4 class="text-base font-bold text-slate-900">أقرب الاستحقاقات</h4>
                            <span class="text-sm font-semibold text-slate-500">{{ clientPortal.upcoming_dues.length }}</span>
                        </div>
                        <div v-if="clientPortal.upcoming_dues.length" class="mt-4 space-y-3">
                            <Link
                                v-for="due in clientPortal.upcoming_dues"
                                :key="due.id"
                                :href="due.show_url"
                                class="block rounded-[24px] border border-slate-200 bg-slate-50 px-4 py-4 transition hover:bg-white"
                            >
                                <p class="font-bold text-slate-900" dir="ltr">{{ due.invoice_number }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ due.project_name || 'بدون مشروع مباشر' }}</p>
                                <p class="mt-1 text-sm text-slate-500">الاستحقاق: {{ formatDate(due.due_date) }}</p>
                                <p class="mt-2 text-sm text-amber-700">المتبقي: {{ formatCurrency(due.due_amount, due.currency) }}</p>
                            </Link>
                        </div>
                        <div v-else class="mt-4 rounded-[24px] border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                            لا توجد استحقاقات قادمة ظاهرة في بيانات العميل الحالية.
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 grid gap-6 xl:grid-cols-[1fr,1fr]">
                <div class="rounded-[30px] border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-base font-bold text-slate-900">آخر المستندات</h4>
                        <span class="text-sm font-semibold text-slate-500">{{ clientPortal.recent_documents.length }}</span>
                    </div>
                    <div v-if="clientPortal.recent_documents.length" class="mt-4 space-y-3">
                        <Link
                            v-for="document in clientPortal.recent_documents"
                            :key="document.id"
                            :href="document.show_url"
                            class="block rounded-[24px] border border-slate-200 bg-slate-50 px-4 py-4 transition hover:bg-white"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold text-slate-900">{{ document.type_label }} <span dir="ltr">{{ document.number }}</span></p>
                                    <p class="mt-1 text-sm text-slate-600">{{ document.title }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ document.project_name || 'بدون مشروع مباشر' }}</p>
                                </div>
                                <span class="text-xs font-semibold text-slate-500">{{ formatDate(document.date) }}</span>
                            </div>
                        </Link>
                    </div>
                    <div v-else class="mt-4 rounded-[24px] border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                        لا توجد مستندات حديثة لهذا العميل بعد.
                    </div>
                </div>

                <div class="rounded-[30px] border border-slate-200 bg-white p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-base font-bold text-slate-900">أحدث المشاريع</h4>
                        <Link :href="route('projects.index')" class="text-sm font-semibold text-teal-700">كل المشاريع</Link>
                    </div>
                    <div v-if="clientPortal.projects.length" class="mt-4 space-y-3">
                        <Link
                            v-for="project in clientPortal.projects"
                            :key="project.id"
                            :href="project.show_url"
                            class="block rounded-[24px] border border-slate-200 bg-slate-50 px-4 py-4 transition hover:bg-white"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold text-slate-900">{{ project.name }}</p>
                                    <p class="mt-1 text-sm text-slate-600">{{ project.currency_label }}</p>
                                    <p class="mt-2 text-sm text-emerald-700">المحصل: {{ formatCurrency(project.collected_total, project.currency) }}</p>
                                    <p class="mt-1 text-sm text-amber-700">المتبقي: {{ formatCurrency(project.outstanding_total, project.currency) }}</p>
                                </div>
                                <StatusBadge
                                    :label="project.status_label"
                                    :tone="projectStatusTone[project.status] || 'slate'"
                                />
                            </div>
                        </Link>
                    </div>
                    <div v-else class="mt-4 rounded-[24px] border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                        لا توجد مشاريع مرتبطة بحساب العميل الحالي.
                    </div>
                </div>
            </div>
        </section>

        <div v-if="!clientPortal" class="grid gap-6 xl:grid-cols-[1.7fr,1fr]">
            <BusinessTrendChart
                :chart="charts.trend"
                :loading="isRefreshing"
                :period-label="period.label"
            />

            <FinancialOverviewChart
                :chart="charts.financialOverview"
                :loading="isRefreshing"
                @navigate="visitChartRoute"
            />
        </div>

        <div v-if="!clientPortal" class="grid gap-6 xl:grid-cols-[1.15fr,0.9fr,1fr]">
            <ProjectsStatusChart
                :chart="charts.projectStatus"
                :loading="isRefreshing"
                @navigate="visitChartRoute"
            />

            <InvoicesStatusChart
                :chart="charts.invoiceStatus"
                :loading="isRefreshing"
                @navigate="visitChartRoute"
            />

            <SalesPipelineChart
                :chart="charts.pipeline"
                :loading="isRefreshing"
                @navigate="visitChartRoute"
            />
        </div>

        <div v-if="!clientPortal" class="grid gap-6 xl:grid-cols-[1.4fr,0.95fr]">
            <ClaimsCollectionsChart
                :chart="charts.claimsCollections"
                :loading="isRefreshing"
                :period-label="period.label"
            />

            <div class="space-y-6">
                <section class="app-surface p-6 sm:p-7">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold tracking-[0.2em] text-teal-700">
                                مؤشرات تشغيلية
                            </p>
                            <h3 class="mt-3 text-xl font-black text-slate-950">
                                ملخص ذكي سريع
                            </h3>
                        </div>
                        <span class="app-soft-badge">
                            مباشر
                        </span>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div class="rounded-[26px] border border-amber-100 bg-amber-50/70 px-4 py-4">
                            <p class="text-sm font-bold text-amber-900">
                                المشاريع المتأخرة
                            </p>
                            <p class="mt-2 text-sm leading-6 text-amber-800/90">
                                يوجد {{ formatNumber(stats.delayedProjects) }} مشروع متأخر يحتاج متابعة عاجلة ضمن الدورة الحالية.
                            </p>
                        </div>

                        <div class="rounded-[26px] border border-emerald-100 bg-emerald-50/70 px-4 py-4">
                            <p class="text-sm font-bold text-emerald-900">
                                الربح النهائي المحقق
                            </p>
                            <p class="mt-2 text-sm leading-6 text-emerald-800/90">
                                صافي الربح المحقق حتى الآن يبلغ {{ formatCurrency(stats.realizedProfitEgp) }} مقابل تكاليف مدفوعة محققة بقيمة {{ formatCurrency(stats.realizedCostsEgp) }}.
                            </p>
                        </div>

                        <div class="rounded-[26px] border border-sky-100 bg-sky-50/70 px-4 py-4">
                            <p class="text-sm font-bold text-sky-900">
                                المتبقي التقديري
                            </p>
                            <p class="mt-2 text-sm leading-6 text-sky-800/90">
                                المتبقي غير المحصل المقدر حتى الآن يساوي {{ formatCurrency(stats.estimatedOutstandingEgp) }}، وهو لا يدخل في الربح المحقق ويُعرض هنا كمؤشر تقديري فقط.
                            </p>
                        </div>
                    </div>
                </section>

                <ChartCard
                    title="الأقرب إلى التسليم"
                    description="راجع هذه القائمة يوميًا وافتح المشروع المطلوب مباشرة لمتابعة مراحله أو تحديث حالته."
                    badge="تنبيه تشغيلي"
                    :loading="isRefreshing"
                    :has-data="nearDeliveryProjects.length > 0"
                >
                    <div class="space-y-3">
                        <Link
                            v-for="project in nearDeliveryProjects"
                            :key="project.id"
                            :href="project.show_url"
                            class="block rounded-[26px] border border-slate-200 bg-slate-50/80 px-4 py-4 transition hover:border-teal-100 hover:bg-white"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold text-slate-900">
                                        {{ project.name }}
                                    </p>
                                    <p class="mt-2 text-sm text-slate-500">
                                        {{ project.client_name || 'بدون عميل محدد' }}
                                    </p>
                                    <p class="mt-2 text-sm text-slate-600">
                                        التسليم المتوقع: {{ formatDate(project.expected_delivery_date) }}
                                    </p>
                                </div>

                                <StatusBadge
                                    :label="project.status_label"
                                    :tone="projectStatusTone[project.status] || 'slate'"
                                />
                            </div>
                        </Link>
                    </div>
                </ChartCard>
            </div>
        </div>

        <ChartCard
            v-if="!clientPortal"
            title="آخر المشاريع"
            description="اضغط على اسم أي مشروع لفتح التفاصيل ومراجعة المراحل والدفعات والمستندات المرتبطة به."
            badge="ملخص سفلي"
            :loading="isRefreshing"
            :has-data="recentProjects.length > 0"
        >
            <div class="overflow-hidden rounded-[30px] border border-slate-200">
                <div class="hidden grid-cols-[1.2fr,0.7fr,0.6fr] gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3 text-xs font-semibold tracking-[0.16em] text-slate-500 md:grid">
                    <span>المشروع</span>
                    <span>التقدم والتسليم</span>
                    <span class="text-left">الحالة</span>
                </div>

                <div
                    v-for="project in recentProjects"
                    :key="project.id"
                    class="grid gap-3 border-b border-slate-200 px-5 py-4 last:border-b-0 md:grid-cols-[1.2fr,0.7fr,0.6fr]"
                >
                    <div>
                        <Link
                            :href="project.show_url"
                            class="font-semibold text-slate-900 transition hover:text-teal-700"
                        >
                            {{ project.name }}
                        </Link>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ project.client_name || 'بدون عميل محدد' }} • {{ project.type_label }}
                        </p>
                    </div>

                    <div class="text-sm text-slate-600">
                        <p class="font-medium text-slate-800">
                            {{ project.progress_percentage }}% إنجاز
                        </p>
                        <p class="mt-1">
                            التسليم المتوقع: {{ formatDate(project.expected_delivery_date) }}
                        </p>
                    </div>

                    <div class="md:text-left">
                        <StatusBadge
                            :label="project.status_label"
                            :tone="projectStatusTone[project.status] || 'slate'"
                        />
                    </div>
                </div>
            </div>
        </ChartCard>
    </div>
</template>
