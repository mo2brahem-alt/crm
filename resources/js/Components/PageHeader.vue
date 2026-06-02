<script setup>
import MotionPanel from '@/Components/ui/MotionPanel.vue';

defineProps({
    eyebrow: {
        type: String,
        default: 'نظام إدارة المشاريع',
    },
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <MotionPanel
        as="section"
        class="app-surface overflow-hidden p-5 sm:p-8"
        :delay="30"
    >
        <div class="absolute inset-x-0 top-0 h-24 bg-gradient-to-l from-teal-400/8 via-cyan-400/6 to-transparent" />

        <div class="relative flex flex-col gap-5 text-center lg:flex-row lg:items-end lg:justify-between lg:text-right">
            <div class="mx-auto max-w-3xl lg:mx-0">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/70 bg-white/60 px-3 py-1.5 text-[11px] font-bold tracking-[0.22em] text-teal-700 shadow-sm backdrop-blur-xl">
                    {{ eyebrow }}
                </div>
                <h1 class="mt-4 text-2xl font-black tracking-tight text-slate-950 sm:text-[2.55rem]">
                    {{ title }}
                </h1>
                <p
                    v-if="description"
                    class="mt-3 max-w-3xl text-sm leading-7 text-slate-600 sm:mt-4 sm:text-base sm:leading-8"
                >
                    {{ description }}
                </p>
            </div>

            <div
                v-if="$slots.actions"
                class="flex w-full flex-col items-center gap-3 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center lg:items-start [&>*]:w-full sm:[&>*]:w-auto"
            >
                <slot name="actions" />
            </div>
        </div>
    </MotionPanel>
</template>
