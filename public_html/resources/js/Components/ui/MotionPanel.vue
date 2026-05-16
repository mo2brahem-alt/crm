<script setup>
import { computed } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    as: {
        type: String,
        default: 'section',
    },
    delay: {
        type: Number,
        default: 0,
    },
    duration: {
        type: Number,
        default: 420,
    },
    blur: {
        type: Number,
        default: 12,
    },
    y: {
        type: Number,
        default: 18,
    },
    hover: {
        type: Boolean,
        default: false,
    },
    hoverY: {
        type: Number,
        default: -4,
    },
});

const initialState = computed(() => ({
    opacity: 0,
    y: props.y,
    filter: `blur(${props.blur}px)`,
}));

const enterState = computed(() => ({
    opacity: 1,
    y: 0,
    filter: 'blur(0px)',
    transition: {
        duration: props.duration,
        delay: props.delay,
    },
}));

const hoveredState = computed(() => (
    props.hover
        ? {
            y: props.hoverY,
            transition: {
                duration: 180,
            },
        }
        : undefined
));
</script>

<template>
    <component
        :is="as"
        v-bind="$attrs"
        v-motion
        :initial="initialState"
        :enter="enterState"
        :hovered="hoveredState"
    >
        <slot />
    </component>
</template>
