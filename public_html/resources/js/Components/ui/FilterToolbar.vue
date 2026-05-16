<script setup>
import MotionPanel from '@/Components/ui/MotionPanel.vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
    description: {
        type: String,
        default: '',
    },
    delay: {
        type: Number,
        default: 60,
    },
});
</script>

<template>
    <MotionPanel
        as="section"
        class="app-filter-toolbar"
        :delay="delay"
    >
        <div
            v-if="title || description || $slots.actions"
            class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
        >
            <div
                v-if="title || description"
                class="max-w-2xl"
            >
                <h3
                    v-if="title"
                    class="text-base font-black text-slate-950 sm:text-lg"
                >
                    {{ title }}
                </h3>
                <p
                    v-if="description"
                    class="mt-2 text-sm leading-7 text-slate-600"
                >
                    {{ description }}
                </p>
            </div>

            <div
                v-if="$slots.actions"
                class="flex flex-wrap items-center gap-3"
            >
                <slot name="actions" />
            </div>
        </div>

        <div class="space-y-4">
            <slot />
        </div>
    </MotionPanel>
</template>
