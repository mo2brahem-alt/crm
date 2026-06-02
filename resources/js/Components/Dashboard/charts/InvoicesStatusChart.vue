<script setup>
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { VChart } from '@/lib/echarts';
import {
    baseLegend,
    dashboardFontFamily,
    dashboardPalette,
    dashboardTokens,
    hasItemsData,
    itemTooltipFormatter,
    sumItems,
} from '@/lib/dashboardCharts';
import { formatNumber } from '@/lib/formatters';
import { computed } from 'vue';

const emit = defineEmits(['navigate']);

const props = defineProps({
    chart: {
        type: Object,
        required: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const nonZeroItems = computed(() => props.chart.items.filter((item) => Number(item.value) > 0));
const hasData = computed(() => hasItemsData(props.chart?.items));
const totalCount = computed(() => sumItems(props.chart?.items));

const colorMap = [
    dashboardPalette.sky,
    dashboardPalette.amber,
    dashboardPalette.emerald,
    dashboardPalette.rose,
    dashboardPalette.slate,
    dashboardPalette.indigo,
];

const chartOption = computed(() => ({
    color: colorMap,
    tooltip: {
        trigger: 'item',
        backgroundColor: dashboardTokens.tooltip,
        borderWidth: 0,
        padding: [12, 14],
        textStyle: {
            color: dashboardTokens.tooltipText,
            fontFamily: dashboardFontFamily,
            fontSize: 12,
        },
        extraCssText: 'border-radius: 18px; box-shadow: 0 18px 45px rgba(15,23,42,0.24);',
        formatter: (params) => itemTooltipFormatter({
            title: params.name,
            value: params.value,
            accent: params.color,
            valueFormatter: formatNumber,
        }),
    },
    legend: {
        ...baseLegend,
        bottom: 2,
    },
    series: [
        {
            type: 'pie',
            radius: ['56%', '76%'],
            center: ['50%', '42%'],
            avoidLabelOverlap: true,
            itemStyle: {
                borderColor: '#ffffff',
                borderWidth: 4,
            },
            label: {
                show: false,
            },
            emphasis: {
                scale: true,
                scaleSize: 6,
            },
            data: nonZeroItems.value.map((item) => ({
                name: item.label,
                value: item.value,
            })),
        },
    ],
}));

const onChartClick = (event) => {
    const item = nonZeroItems.value?.[event.dataIndex];

    if (item?.route) {
        emit('navigate', item.route);
    }
};
</script>

<template>
    <ChartCard
        title="حالات الفواتير"
        description="تفصيل بصري سريع للفواتير حسب حالة السداد الحالية، مع انتقال مباشر إلى شاشة الفواتير عند الضغط على أي شريحة."
        :loading="loading"
        :has-data="hasData"
    >
        <div class="relative">
            <VChart
                :option="chartOption"
                autoresize
                style="height: 360px"
                @click="onChartClick"
            />

            <div class="pointer-events-none absolute inset-x-0 top-[30%] text-center">
                <p class="text-xs font-semibold tracking-[0.18em] text-slate-500">
                    إجمالي الفواتير
                </p>
                <p class="mt-2 text-3xl font-black text-slate-900">
                    {{ formatNumber(totalCount) }}
                </p>
            </div>
        </div>
    </ChartCard>
</template>
