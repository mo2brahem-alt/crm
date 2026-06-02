<script setup>
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { VChart } from '@/lib/echarts';
import {
    dashboardFontFamily,
    dashboardPalette,
    dashboardTokens,
    directCurrencyTooltip,
    hasItemsData,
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

const pipelineItems = computed(() => props.chart.items.filter((item) => Number(item.value) > 0));
const hasData = computed(() => hasItemsData(props.chart?.items));
const colors = [
    dashboardPalette.sky,
    dashboardPalette.teal,
    dashboardPalette.emerald,
    dashboardPalette.amber,
    dashboardPalette.indigo,
];

const chartOption = computed(() => ({
    color: colors,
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
        formatter: (params) => directCurrencyTooltip(params.name, params.value, params.color, [
            {
                label: 'عدد السجلات',
                value: formatNumber(pipelineItems.value?.[params.dataIndex]?.count ?? 0),
            },
        ]),
    },
    series: [
        {
            type: 'funnel',
            left: '8%',
            top: 10,
            bottom: 10,
            width: '84%',
            minSize: '22%',
            maxSize: '100%',
            sort: 'descending',
            gap: 6,
            label: {
                show: true,
                position: 'inside',
                color: '#ffffff',
                fontFamily: dashboardFontFamily,
                fontWeight: 700,
                formatter: ({ data }) => data.name,
            },
            labelLine: {
                show: false,
            },
            itemStyle: {
                borderRadius: 16,
                borderColor: '#ffffff',
                borderWidth: 3,
            },
            emphasis: {
                label: {
                    fontSize: 13,
                },
            },
            data: pipelineItems.value.map((item) => ({
                name: item.label,
                value: item.value,
            })),
        },
    ],
}));

const onChartClick = (event) => {
    const item = pipelineItems.value?.[event.dataIndex];

    if (item?.route) {
        emit('navigate', item.route);
    }
};
</script>

<template>
    <ChartCard
        title="مسار العمل التجاري"
        description="يعرض رحلة العمل التجارية بقيم موحدة إلى الجنيه المصري، مع بقاء التحصيل كمؤشر محقق فعلي والبقية كمراحل تقديرية تشغيلية."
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
