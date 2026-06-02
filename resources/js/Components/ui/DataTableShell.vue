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
        default: 110,
    },
    mobileScrollHint: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <MotionPanel
        as="section"
        class="app-table-shell overflow-hidden"
        :delay="delay"
    >
        <div
            v-if="title || description || $slots.headerActions"
            class="app-table-shell__header"
        >
            <div class="max-w-3xl">
                <h2
                    v-if="title"
                    class="text-lg font-black text-slate-950 sm:text-xl"
                >
                    {{ title }}
                </h2>
                <p
                    v-if="description"
                    class="mt-2 text-sm leading-7 text-slate-600"
                >
                    {{ description }}
                </p>
            </div>

            <div
                v-if="$slots.headerActions"
                class="flex flex-wrap items-center gap-3"
            >
                <slot name="headerActions" />
            </div>
        </div>

        <div
            v-if="$slots.toolbar"
            class="app-table-shell__toolbar"
        >
            <slot name="toolbar" />
        </div>

        <div class="min-w-0">
            <slot />
        </div>

        <p
            v-if="$slots.default && mobileScrollHint"
            class="px-4 pb-4 text-xs font-semibold text-slate-500 sm:px-6 md:hidden"
        >
            {{ mobileScrollHint }}
        </p>

        <div
            v-if="$slots.footer"
            class="app-table-shell__footer"
        >
            <slot name="footer" />
        </div>
    </MotionPanel>
</template>
