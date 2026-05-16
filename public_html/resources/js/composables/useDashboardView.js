import { formatCurrency, formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { router } from '@inertiajs/vue3';
import {
    BanknoteArrowDown,
    BriefcaseBusiness,
    CircleDashed,
    ReceiptText,
    WalletCards,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

export const useDashboardView = (props) => {
    const isRefreshing = ref(false);
    const isClientPortal = computed(() => Boolean(props.clientPortal));
    const safeNumber = (value) => (Number.isFinite(Number(value)) ? Number(value) : 0);
    const realizedNet = computed(() => (safeNumber(props.stats.realizedProfitEgp) > 0
        ? safeNumber(props.stats.realizedProfitEgp)
        : -safeNumber(props.stats.realizedLossEgp)));
    const costsLabel = computed(() => props.dashboardFinancials?.costs_label || 'التكاليف المدفوعة');

    const kpis = computed(() => {
        if (isClientPortal.value) {
            return [
                {
                    label: 'عدد المشاريع',
                    value: formatNumber(props.stats.projectsCount),
                    context: `${formatNumber(props.stats.ongoingProjects)} مشروع جاري و${formatNumber(props.stats.completedProjects)} مشروع مكتمل`,
                    tone: 'slate',
                    icon: BriefcaseBusiness,
                },
                {
                    label: 'المشاريع النشطة',
                    value: formatNumber(props.stats.ongoingProjects),
                    context: `${formatNumber(props.stats.delayedProjects)} مشروع متأخر يحتاج متابعة`,
                    tone: 'sky',
                    icon: CircleDashed,
                },
                {
                    label: 'القيمة التعاقدية',
                    value: formatCurrency(props.stats.contractualTotalEstimatedEgp),
                    context: `${formatNumber(props.clientPortal?.summary?.contracts_count ?? 0)} عقد مرتبط بحسابك`,
                    tone: 'teal',
                    icon: WalletCards,
                },
                {
                    label: 'إجمالي المحصل',
                    value: formatCurrency(props.stats.realizedCollectedEgp),
                    context: `${formatNumber(props.clientPortal?.summary?.invoices_count ?? 0)} فاتورة مرتبطة بمشاريعك`,
                    tone: 'emerald',
                    icon: BanknoteArrowDown,
                },
                {
                    label: 'إجمالي المتبقي',
                    value: formatCurrency(props.stats.estimatedOutstandingEgp),
                    context: `${formatNumber(props.stats.nearDeliveryProjects)} مشروعًا قريبًا من التسليم`,
                    tone: 'amber',
                    icon: ReceiptText,
                },
            ];
        }

        return [
            {
                label: 'عدد العملاء',
                value: formatNumber(props.stats.clientsCount),
                context: `${formatNumber(props.stats.projectsCount)} مشروع داخل النظام`,
                tone: 'slate',
                icon: BriefcaseBusiness,
            },
            {
                label: 'المشاريع النشطة',
                value: formatNumber(props.stats.ongoingProjects),
                context: `${formatNumber(props.stats.delayedProjects)} مشروع متأخر يحتاج متابعة`,
                tone: 'sky',
                icon: CircleDashed,
            },
            {
                label: 'القيمة التعاقدية التقديرية',
                value: formatCurrency(props.stats.contractualTotalEstimatedEgp),
                context: `${formatCurrency(safeNumber(props.stats.realizedCostsEgp))} ${costsLabel.value}`,
                tone: 'teal',
                icon: WalletCards,
            },
            {
                label: 'المحصل المحقق',
                value: formatCurrency(props.stats.realizedCollectedEgp),
                context: realizedNet.value >= 0
                    ? `${formatCurrency(safeNumber(props.stats.realizedProfitEgp))} ربح محقق`
                    : `${formatCurrency(safeNumber(props.stats.realizedLossEgp))} خسارة محققة`,
                tone: 'emerald',
                icon: BanknoteArrowDown,
            },
            {
                label: 'المتبقي التقديري',
                value: formatCurrency(props.stats.estimatedOutstandingEgp),
                context: `${formatNumber(props.stats.nearDeliveryProjects)} مشروعًا قريبًا من التسليم`,
                tone: 'amber',
                icon: ReceiptText,
            },
        ];
    });

    const strategicInsights = computed(() => {
        if (isClientPortal.value) {
            return [
                {
                    title: 'مشاريعك الحالية',
                    description: 'راجع عدد المشاريع الجارية والمتأخرة لمعرفة ما يحتاج متابعة مع فريق التنفيذ.',
                },
                {
                    title: 'الموقف المالي',
                    description: 'يعرض هذا القسم المحصل والمتبقي الخاصين بمشاريعك الحالية، ويمكنك فتح الفواتير أو المشاريع من اللوحة عند الحاجة.',
                },
                {
                    title: 'ما الذي يظهر هنا؟',
                    description: 'تعرض البوابة المشاريع والعقود والمطالبات والفواتير والاستحقاقات المرتبطة بحسابك فقط.',
                },
            ];
        }

        return [
            {
                title: 'المشاريع المفتوحة',
                description: 'ابدأ بهذه البطاقات لمعرفة عدد المشاريع الجارية والمتأخرة قبل فتح القوائم التفصيلية.',
            },
            {
                title: 'الموقف المالي',
                description: 'راجع المحصل والمتبقي سريعًا من البطاقات، ثم افتح الرسم أو القائمة المرتبطة لمزيد من التفاصيل.',
            },
            {
                title: 'استخدام اللوحة',
                description: 'اختر الفترة من أعلى اليمين، ثم اضغط على أي رسم أو بطاقة للانتقال إلى القائمة المرتبطة بها.',
            },
        ];
    });

    const quickActions = [
        {
            title: 'عروض الأسعار',
            description: 'افتح القائمة لمراجعة العروض الحالية وإنشاء عرض جديد أو متابعة حالة القبول.',
            href: route('quotations.index'),
            label: 'فتح العروض',
        },
        {
            title: 'العقود',
            description: 'افتح العقود لمراجعة حالاتها والدفعات والمستندات المرتبطة بكل عقد.',
            href: route('contracts.index'),
            label: 'فتح العقود',
        },
        {
            title: 'المشاريع',
            description: 'افتح المشاريع لمتابعة المراحل والدفعات والمطالبات والفواتير الخاصة بكل مشروع.',
            href: route('projects.index'),
            label: 'فتح المشاريع',
        },
    ];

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

    const selectedPeriodValue = computed(() => props.filters.period || props.period.value);
    const periodSummary = computed(() => `${formatDate(props.period.from)} - ${formatDate(props.period.to)}`);

    const refreshDashboard = (periodValue) => {
        if (periodValue === selectedPeriodValue.value || isRefreshing.value) {
            return;
        }

        isRefreshing.value = true;

        router.get(
            route('dashboard'),
            { period: periodValue },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
                only: ['stats', 'dashboardFinancials', 'charts', 'recentProjects', 'nearDeliveryProjects', 'period', 'periodOptions', 'filters', 'clientPortal'],
                onFinish: () => {
                    isRefreshing.value = false;
                },
            },
        );
    };

    const visitChartRoute = (target) => {
        if (!target) {
            return;
        }

        router.visit(target, {
            preserveScroll: true,
        });
    };

    return {
        isRefreshing,
        kpis,
        strategicInsights,
        quickActions,
        projectStatusTone,
        selectedPeriodValue,
        periodSummary,
        refreshDashboard,
        visitChartRoute,
    };
};
