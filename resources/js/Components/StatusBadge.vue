<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    tone: {
        type: String,
        default: 'slate',
    },
});

const toneClasses = computed(() => ({
    slate: 'border-slate-200 bg-slate-100/90 text-slate-700',
    teal: 'border-teal-200 bg-teal-50/90 text-teal-700',
    emerald: 'border-emerald-200 bg-emerald-50/90 text-emerald-700',
    amber: 'border-amber-200 bg-amber-50/90 text-amber-700',
    rose: 'border-rose-200 bg-rose-50/90 text-rose-700',
    sky: 'border-sky-200 bg-sky-50/90 text-sky-700',
}[props.tone] ?? 'border-slate-200 bg-slate-100/90 text-slate-700'));
</script>

<template>
    <span
        class="status-pill"
        :class="toneClasses"
    >
        {{ label }}
    </span>
</template>
