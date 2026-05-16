<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="app-button-secondary text-xs uppercase tracking-[0.22em] disabled:opacity-25"
    >
        <slot />
    </button>
</template>
