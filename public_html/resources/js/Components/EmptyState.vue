<script setup>
import MotionPanel from '@/Components/ui/MotionPanel.vue';
import { Sparkles } from 'lucide-vue-next';

defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <MotionPanel
        as="div"
        class="app-empty-state"
        :delay="90"
    >
        <div class="app-empty-state__orb">
            <Sparkles class="h-6 w-6" />
        </div>
        <p class="text-lg font-bold text-slate-900">
            {{ title }}
        </p>
        <p class="mt-3 text-sm leading-7 text-slate-600">
            {{ description }}
        </p>

        <div
            v-if="$slots.actions"
            class="mt-6 flex justify-center"
        >
            <slot name="actions" />
        </div>
    </MotionPanel>
</template>
