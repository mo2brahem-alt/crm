<script setup>
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { VChart } from '@/lib/echarts';
import {
    axisTooltipFormatter,
    baseLegend,
    chartGrid,
    dashboardFontFamily,
    dashboardPalette,
    dashboardTokens,
    formatCurrencyAxis,
    hasSeriesData,
    neutralAxisStyle,
} from '@/lib/dashboardCharts';
import { formatCurrency } from '@/lib/formatters';
import { computed } from 'vue';

const props = defineProps({
    chart: {
        type: Object,
        required: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    periodLabel: {
        type: String,
        default: '',
    },
});

const seriesByKey = computed(() => Object.fromEntries(props.chart.series.map((series) => [series.key, series])));
const hasData = computed(() => hasSeriesData(props.chart?.series));

const chartOption = computed(() => ({
    color: [dashboardPalette.sky, dashboardPalette.emerald, dashboardPalette.indigo],
    tooltip: {
        trigger: 'axis',
        backgroundColor: dashboardTokens.tooltip,
        borderWidth: 0,
        padding: [12, 14],
        textStyle: {
            color: dashboardTokens.tooltipText,
            fontFamily: dashboardFontFamily,
            fontSize: 12,
        },
        extraCssText: 'border-radius: 18px; box-shadow: 0 18px 45px rgba(15,23,42,0.24);',
        formatter: (params) => axisTooltipFormatter(params, formatCurrency),
        axisPointer: {
            type: 'shadow',
        },
    },
    legend: baseLegend,
    grid: chartGrid,
    xAxis: {
        type: 'category',
        data: props.chart.categories,
        axisLine: neutralAxisStyle.axisLine,
        axisTick: neutralAxisStyle.axisTick,
        axisLabel: {
            ...neutralAxisStyle.axisLabel,
            hideOverlap: true,
        },
    },
    yAxis: {
        type: 'value',
        position: 'right',
        axisLine: neutralAxisStyle.axisLine,
        axisTick: neutralAxisStyle.axisTick,
        axisLabel: {
            ...neutralAxisStyle.axisLabel,
            formatter: formatCurrencyAxis,
        },
        splitLine: neutralAxisStyle.splitLine,
    },
    series: [
        {
            name: seriesByKey.value.claims?.name,
            type: 'bar',
            stack: 'documents',
            barMaxWidth: 18,
            itemStyle: {
                borderRadius: [12, 12, 0, 0],
            },
            data: seriesByKey.value.claims?.data ?? [],
        },
        {
            name: seriesByKey.value.collected?.name,
            type: 'bar',
            stack: 'documents',
            barMaxWidth: 18,
            itemStyle: {
                borderRadius: [12, 12, 0, 0],
            },
            data: seriesByKey.value.collected?.data ?? [],
        },
        {
            name: seriesByKey.value.remaining?.name,
            type: 'line',
            smooth: true,
            showSymbol: false,
            lineStyle: {
                width: 2.5,
                type: 'dashed',
            },
            data: seriesByKey.value.remaining?.data ?? [],
        },
    ],
}));
</script>

<template>
    <ChartCard
        title="المطالبات والتحصيل والمتبقي"
        description="يعرض المطالبات كقيمة تقديرية، ويقارنها بالتحصيل المحقق فعليًا وبالمتبقي التقديري غير المحقق خلال الفترة المحددة."
        :badge="periodLabel"
        :loading="loading"
        :has-data="hasData"
    >
        <VChart
            :option="chartOption"
            autoresize
            style="height: 360px"
        />
    </ChartCard>
</template>
