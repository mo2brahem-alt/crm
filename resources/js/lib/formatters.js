const defaultLocale = 'ar-EG';
const defaultCurrency = 'EGP';

export const formatNumber = (value) => new Intl.NumberFormat(defaultLocale).format(Number(value ?? 0));

export const formatCurrency = (value, currency = defaultCurrency) =>
    new Intl.NumberFormat(defaultLocale, {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(Number(value ?? 0));

export const formatCompactNumber = (value) =>
    new Intl.NumberFormat(defaultLocale, {
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(Number(value ?? 0));

export const formatCompactCurrency = (value, currency = defaultCurrency) =>
    new Intl.NumberFormat(defaultLocale, {
        style: 'currency',
        currency,
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(Number(value ?? 0));

export const formatPercent = (value) =>
    new Intl.NumberFormat(defaultLocale, {
        style: 'percent',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format((Number(value ?? 0)) / 100);

export const formatDate = (value, options = {}) => {
    if (!value) {
        return 'غير متوفر';
    }

    return new Intl.DateTimeFormat(defaultLocale, {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        ...options,
    }).format(new Date(value));
};

export const formatFileSize = (value) => {
    const size = Number(value ?? 0);

    if (size < 1024) {
        return `${formatNumber(size)} بايت`;
    }

    if (size < 1024 * 1024) {
        return `${(size / 1024).toFixed(1)} ك.ب`;
    }

    return `${(size / (1024 * 1024)).toFixed(1)} م.ب`;
};
