<script setup>
import MotionPanel from '@/Components/ui/MotionPanel.vue';
import { computed } from 'vue';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    context: {
        type: String,
        default: '',
    },
    tone: {
        type: String,
        default: 'slate',
    },
});

const toneClasses = computed(() => ({
    slate: 'bg-slate-900 text-white shadow-slate-900/25',
    teal: 'bg-teal-600 text-white shadow-teal-700/25',
    sky: 'bg-sky-600 text-white shadow-sky-700/25',
    amber: 'bg-amber-500 text-slate-950 shadow-amber-500/25',
    emerald: 'bg-emerald-600 text-white shadow-emerald-700/25',
}[props.tone] ?? 'bg-slate-900 text-white shadow-slate-900/25'));
</script>

<template>
    <MotionPanel
        as="article"
        class="dashboard-kpi-card"
        hover
        :delay="70"
    >
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <p class="text-[10px] font-semibold tracking-[0.18em] text-slate-500 sm:text-[11px] sm:tracking-[0.2em]">
                    {{ label }}
                </p>

                <p class="metric-value mt-3 text-[1.65rem] font-black tracking-tight text-slate-950 sm:text-[1.9rem]">
                    {{ value }}
                </p>

                <p
                    v-if="context"
                    class="mt-2 text-xs leading-5 text-slate-500 sm:leading-6"
                >
                    {{ context }}
                </p>
            </div>

            <div
                v-if="$slots.icon"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[18px] shadow-lg"
                :class="toneClasses"
            >
                <slot name="icon" />
            </div>
        </div>
    </MotionPanel>
</template>
