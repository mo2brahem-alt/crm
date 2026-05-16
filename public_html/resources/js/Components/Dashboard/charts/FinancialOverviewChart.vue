<script setup>
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { VChart } from '@/lib/echarts';
import {
    dashboardFontFamily,
    dashboardPalette,
    dashboardTokens,
    formatCurrencyAxis,
    hasItemsData,
    itemTooltipFormatter,
    neutralAxisStyle,
} from '@/lib/dashboardCharts';
import { formatCurrency } from '@/lib/formatters';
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

const hasData = computed(() => hasItemsData(props.chart?.items));

const colorByKey = {
    contractual_total_estimated: dashboardPalette.sky,
    realized_costs: dashboardPalette.amber,
    realized_profit: dashboardPalette.teal,
    realized_loss: dashboardPalette.rose,
    realized_collected: dashboardPalette.emerald,
    estimated_outstanding: dashboardPalette.indigo,
};

const chartOption = computed(() => ({
    grid: {
        top: 10,
        left: 8,
        right: 20,
        bottom: 12,
        containLabel: true,
    },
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
            valueFormatter: formatCurrency,
        }),
    },
    xAxis: {
        type: 'value',
        position: 'top',
        axisLine: neutralAxisStyle.axisLine,
        axisTick: neutralAxisStyle.axisTick,
        axisLabel: {
            ...neutralAxisStyle.axisLabel,
            formatter: formatCurrencyAxis,
        },
        splitLine: neutralAxisStyle.splitLine,
    },
    yAxis: {
        type: 'category',
        data: props.chart.items.map((item) => item.label),
        axisLine: {
            show: false,
        },
        axisTick: {
            show: false,
        },
        axisLabel: {
            color: dashboardTokens.text,
            fontFamily: dashboardFontFamily,
            fontSize: 12,
            fontWeight: 700,
        },
    },
    series: [
        {
            type: 'bar',
            showBackground: true,
            backgroundStyle: {
                color: 'rgba(226, 232, 240, 0.45)',
                borderRadius: 999,
            },
            barWidth: 18,
            data: props.chart.items.map((item) => ({
                value: item.value,
                itemStyle: {
                    color: colorByKey[item.key] ?? dashboardPalette.indigo,
                    borderRadius: 999,
                },
            })),
            label: {
                show: true,
                position: 'right',
                color: dashboardTokens.text,
                fontFamily: dashboardFontFamily,
                fontWeight: 700,
                formatter: ({ value }) => formatCurrency(value),
            },
        },
    ],
}));

const onChartClick = (event) => {
    const item = props.chart.items?.[event.dataIndex];

    if (item?.route) {
        emit('navigate', item.route);
    }
};
</script>

<template>
    <ChartCard
        title="المقارنة المالية النهائية"
        description="مقارنة مباشرة بين القيم المحققة والقيم التقديرية داخل الداشبورد، مع توحيد العرض بالكامل إلى الجنيه المصري EGP."
        :loading="loading"
        :has-data="hasData"
    >
        <VChart
            :option="chartOption"
            autoresize
            style="height: 420px"
            @click="onChartClick"
        />
    </ChartCard>
</template>
