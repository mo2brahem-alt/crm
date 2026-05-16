<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import MotionPanel from '@/Components/ui/MotionPanel.vue';
import { chartEmptyDescription, chartEmptyTitle } from '@/lib/dashboardCharts';

defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: '',
    },
    badge: {
        type: String,
        default: '',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    hasData: {
        type: Boolean,
        default: true,
    },
    emptyTitle: {
        type: String,
        default: chartEmptyTitle,
    },
    emptyDescription: {
        type: String,
        default: chartEmptyDescription,
    },
    bodyClass: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <MotionPanel
        as="section"
        class="app-surface h-full overflow-hidden p-6 sm:p-7"
        :delay="90"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-2xl">
                <span
                    v-if="badge"
                    class="app-soft-badge"
                >
                    {{ badge }}
                </span>

                <h3 class="mt-3 text-lg font-bold text-slate-900 sm:text-xl">
                    {{ title }}
                </h3>

                <p
                    v-if="description"
                    class="mt-2 text-sm leading-6 text-slate-600"
                >
                    {{ description }}
                </p>
            </div>

            <slot name="actions" />
        </div>

        <div class="mt-6">
            <div
                v-if="loading"
                class="dashboard-chart-skeleton mb-5"
            >
                <div class="dashboard-chart-skeleton__bar w-1/3" />
                <div class="dashboard-chart-skeleton__panel mt-4" />
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="dashboard-chart-skeleton__bar w-full" />
                    <div class="dashboard-chart-skeleton__bar w-full" />
                    <div class="dashboard-chart-skeleton__bar w-full" />
                </div>
            </div>

            <div
                v-if="hasData"
                :class="bodyClass"
            >
                <slot />
            </div>

            <EmptyState
                v-else
                :title="emptyTitle"
                :description="emptyDescription"
            />
        </div>
    </MotionPanel>
</template>
