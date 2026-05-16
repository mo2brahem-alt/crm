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

const colorMap = {
    collections_realized: dashboardPalette.emerald,
    costs_realized: dashboardPalette.amber,
    net_realized: dashboardPalette.teal,
};

const hasData = computed(() => hasSeriesData(props.chart?.series));

const chartOption = computed(() => ({
    color: props.chart.series.map((series) => colorMap[series.key] ?? dashboardPalette.indigo),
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
            type: 'line',
            lineStyle: {
                color: dashboardPalette.teal,
                opacity: 0.22,
                width: 1.5,
            },
        },
    },
    legend: baseLegend,
    grid: chartGrid,
    xAxis: {
        type: 'category',
        boundaryGap: false,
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
    series: props.chart.series.map((series) => ({
        name: series.name,
        type: 'line',
        smooth: true,
        showSymbol: false,
        symbolSize: 8,
        lineStyle: {
            width: 3.25,
        },
        areaStyle: {
            color: {
                type: 'linear',
                x: 0,
                y: 0,
                x2: 0,
                y2: 1,
                colorStops: [
                    {
                        offset: 0,
                        color: `${colorMap[series.key] ?? dashboardPalette.indigo}55`,
                    },
                    {
                        offset: 1,
                        color: `${colorMap[series.key] ?? dashboardPalette.indigo}05`,
                    },
                ],
            },
        },
        emphasis: {
            focus: 'series',
        },
        data: series.data,
    })),
}));
</script>

<template>
    <ChartCard
        title="تطور التحصيل والتكلفة والصافي"
        description="يعرض التحصيل المحقق والتكاليف المدفوعة وصافي النتيجة المحققة عبر الزمن، وكلها محسوبة بالجنيه المصري حسب تاريخ الحركة المالية الفعلية."
        :badge="periodLabel"
        :loading="loading"
        :has-data="hasData"
    >
        <VChart
            :option="chartOption"
            autoresize
            style="height: 430px"
        />
    </ChartCard>
</template>
