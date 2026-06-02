<script setup>
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { VChart } from '@/lib/echarts';
import {
    dashboardFontFamily,
    dashboardPalette,
    dashboardTokens,
    formatNumberAxis,
    hasItemsData,
    itemTooltipFormatter,
    neutralAxisStyle,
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

const hasData = computed(() => hasItemsData(props.chart?.items));

const chartOption = computed(() => ({
    grid: {
        top: 8,
        left: 8,
        right: 18,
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
            valueFormatter: formatNumber,
        }),
    },
    xAxis: {
        type: 'value',
        position: 'top',
        axisLine: neutralAxisStyle.axisLine,
        axisTick: neutralAxisStyle.axisTick,
        axisLabel: {
            ...neutralAxisStyle.axisLabel,
            formatter: formatNumberAxis,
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
            fontWeight: 600,
            fontSize: 12,
        },
    },
    series: [
        {
            type: 'bar',
            barWidth: 18,
            data: props.chart.items.map((item, index) => ({
                value: item.value,
                itemStyle: {
                    color: [
                        dashboardPalette.sky,
                        dashboardPalette.teal,
                        dashboardPalette.amber,
                        dashboardPalette.emerald,
                        dashboardPalette.indigo,
                        dashboardPalette.slate,
                        dashboardPalette.rose,
                    ][index % 7],
                    borderRadius: [12, 12, 12, 12],
                },
            })),
            label: {
                show: true,
                position: 'left',
                color: dashboardTokens.text,
                fontFamily: dashboardFontFamily,
                fontWeight: 700,
                formatter: ({ value }) => formatNumber(value),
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
        title="المشاريع حسب الحالة"
        description="يوضح توزيع المشاريع الحالية على حالات التنفيذ المختلفة، ويمكن الضغط على أي حالة للانتقال إلى القائمة المفلترة."
        :loading="loading"
        :has-data="hasData"
    >
        <VChart
            :option="chartOption"
            autoresize
            style="height: 360px"
            @click="onChartClick"
        />
    </ChartCard>
</template>
