import {
    formatCompactCurrency,
    formatCompactNumber,
    formatCurrency,
    formatNumber,
} from '@/lib/formatters';

export const dashboardPalette = Object.freeze({
    teal: '#0f766e',
    sky: '#0284c7',
    emerald: '#059669',
    amber: '#d97706',
    slate: '#334155',
    indigo: '#4f46e5',
    cyan: '#0891b2',
    rose: '#e11d48',
});

export const dashboardTokens = Object.freeze({
    text: '#0f172a',
    muted: '#64748b',
    soft: '#94a3b8',
    grid: 'rgba(148, 163, 184, 0.18)',
    axis: 'rgba(148, 163, 184, 0.45)',
    tooltip: '#0f172a',
    tooltipText: '#f8fafc',
});

export const dashboardFontFamily = "'IBM Plex Sans Arabic', sans-serif";

export const baseLegend = Object.freeze({
    bottom: 0,
    left: 'center',
    icon: 'roundRect',
    itemWidth: 10,
    itemHeight: 10,
    textStyle: {
        color: dashboardTokens.text,
        fontFamily: dashboardFontFamily,
        fontSize: 12,
    },
});

export const chartGrid = Object.freeze({
    top: 26,
    left: 10,
    right: 10,
    bottom: 64,
    containLabel: true,
});

export const tooltipBase = (formatter) => ({
    backgroundColor: dashboardTokens.tooltip,
    borderWidth: 0,
    padding: [12, 14],
    textStyle: {
        color: dashboardTokens.tooltipText,
        fontFamily: dashboardFontFamily,
        fontSize: 12,
    },
    extraCssText: 'border-radius: 18px; box-shadow: 0 18px 45px rgba(15,23,42,0.24);',
    formatter,
});

export const axisTooltipFormatter = (params, valueFormatter = formatNumber) => {
    const rows = (Array.isArray(params) ? params : [params])
        .map((param) => {
            const value = Array.isArray(param.value) ? param.value.at(-1) : param.value;

            return `
                <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:8px;">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="display:inline-flex;width:9px;height:9px;border-radius:999px;background:${param.color};"></span>
                        <span>${param.seriesName}</span>
                    </div>
                    <strong style="font-weight:700;">${valueFormatter(value)}</strong>
                </div>
            `;
        })
        .join('');

    return `
        <div style="min-width:190px;">
            <div style="font-weight:700;">${params?.[0]?.axisValueLabel ?? ''}</div>
            ${rows}
        </div>
    `;
};

export const itemTooltipFormatter = ({
    title,
    value,
    valueFormatter = formatNumber,
    accent,
    meta = [],
}) => {
    const details = meta
        .filter((entry) => entry?.label)
        .map(
            (entry) => `
                <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:8px;">
                    <span>${entry.label}</span>
                    <strong style="font-weight:700;">${entry.value}</strong>
                </div>
            `,
        )
        .join('');

    return `
        <div style="min-width:180px;">
            <div style="display:flex;align-items:center;gap:8px;font-weight:700;">
                ${accent ? `<span style="display:inline-flex;width:10px;height:10px;border-radius:999px;background:${accent};"></span>` : ''}
                <span>${title}</span>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:10px;">
                <span>القيمة</span>
                <strong style="font-weight:700;">${valueFormatter(value)}</strong>
            </div>
            ${details}
        </div>
    `;
};

export const hasSeriesData = (series = []) =>
    series.some((entry) => Array.isArray(entry?.data) && entry.data.some((value) => Number(value ?? 0) > 0));

export const hasItemsData = (items = []) =>
    items.some((entry) => Number(entry?.value ?? 0) > 0);

export const sumItems = (items = []) =>
    items.reduce((total, entry) => total + Number(entry?.value ?? 0), 0);

export const formatCurrencyAxis = (value) => formatCompactCurrency(value);
export const formatNumberAxis = (value) => formatCompactNumber(value);
export const formatCountWithLabel = (value) => `${formatNumber(value)} سجل`;
export const chartEmptyDescription = 'ستظهر المؤشرات هنا تلقائيًا عند توفر بيانات كافية ضمن الفترة المحددة.';
export const chartEmptyTitle = 'لا توجد بيانات كافية لهذه الرسمة بعد';
export const neutralAxisStyle = Object.freeze({
    axisLine: {
        lineStyle: {
            color: dashboardTokens.axis,
        },
    },
    axisTick: {
        show: false,
    },
    axisLabel: {
        color: dashboardTokens.muted,
        fontFamily: dashboardFontFamily,
        fontSize: 11,
    },
    splitLine: {
        lineStyle: {
            color: dashboardTokens.grid,
        },
    },
});

export const directCurrencyTooltip = (title, value, accent, meta = []) =>
    itemTooltipFormatter({
        title,
        value,
        accent,
        valueFormatter: formatCurrency,
        meta,
    });
