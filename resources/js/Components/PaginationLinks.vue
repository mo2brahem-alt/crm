<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="app-pagination"
    >
        <component
            :is="link.url ? Link : 'span'"
            v-for="link in links"
            :key="`${link.label}-${link.url}`"
            :href="link.url || undefined"
            class="app-pagination__link"
            :class="[
                link.active ? 'app-pagination__link-active' : '',
                !link.url ? 'cursor-not-allowed opacity-50 hover:bg-white/70 hover:text-slate-600' : '',
            ]"
            preserve-scroll
        >
            <span v-html="link.label" />
        </component>
    </nav>
</template>
