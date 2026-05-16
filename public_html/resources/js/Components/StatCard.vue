<script setup>
import MotionPanel from '@/Components/ui/MotionPanel.vue';
import { computed } from 'vue';

const props = defineProps({
    tone: {
        type: String,
        default: 'slate',
    },
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [Number, String],
        required: true,
    },
    hint: {
        type: String,
        default: '',
    },
});

const toneClasses = computed(() => ({
    slate: 'bg-slate-900 text-white shadow-slate-900/20',
    teal: 'bg-teal-600 text-white shadow-teal-700/20',
    sky: 'bg-sky-600 text-white shadow-sky-700/20',
    amber: 'bg-amber-500 text-slate-950 shadow-amber-500/20',
    rose: 'bg-rose-500 text-white shadow-rose-600/20',
    emerald: 'bg-emerald-600 text-white shadow-emerald-700/20',
}[props.tone] ?? 'bg-slate-900 text-white shadow-slate-900/20'));
</script>

<template>
    <MotionPanel
        as="article"
        class="app-surface overflow-hidden p-5 sm:p-6"
        hover
        :delay="50"
    >
        <div class="absolute inset-x-6 top-0 h-20 rounded-b-[28px] bg-gradient-to-b from-white/70 to-transparent" />

        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-bold tracking-[0.2em] text-slate-500">
                    {{ label }}
                </p>
                <p class="metric-value mt-4 text-[2.4rem] font-black tracking-tight text-slate-950">
                    {{ value }}
                </p>
                <p
                    v-if="hint"
                    class="mt-3 max-w-md text-sm leading-7 text-slate-600"
                >
                    {{ hint }}
                </p>
            </div>

            <div
                v-if="$slots.icon"
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[18px] shadow-lg"
                :class="toneClasses"
            >
                <slot name="icon" />
            </div>
        </div>
    </MotionPanel>
</template>
