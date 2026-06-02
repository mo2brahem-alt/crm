<script setup>
import StatusBadge from '@/Components/StatusBadge.vue';
import { computed } from 'vue';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    imageUrl: {
        type: String,
        default: '',
    },
    imageAlt: {
        type: String,
        default: '',
    },
    initials: {
        type: String,
        default: '',
    },
    badgeLabel: {
        type: String,
        default: '',
    },
    badgeTone: {
        type: String,
        default: 'slate',
    },
    icon: {
        type: [Object, Function],
        default: null,
    },
});

const fallbackInitials = computed(() => props.initials || props.title.trim().charAt(0));
</script>

<template>
    <article class="app-mobile-card text-center md:hidden">
        <div class="flex flex-col items-center gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-[18px] border border-slate-200 bg-slate-50">
                <img
                    v-if="imageUrl"
                    :src="imageUrl"
                    :alt="imageAlt || title"
                    class="h-full w-full object-cover"
                >
                <component
                    :is="icon"
                    v-else-if="icon"
                    class="h-5 w-5 text-slate-600"
                />
                <span
                    v-else
                    class="text-sm font-black text-slate-600"
                >
                    {{ fallbackInitials }}
                </span>
            </div>

            <div class="min-w-0 w-full flex-1">
                <div class="flex flex-col items-center gap-3">
                    <div class="min-w-0 w-full">
                        <p class="truncate text-sm font-black text-slate-950">
                            {{ title }}
                        </p>
                        <p
                            v-if="subtitle"
                            class="mt-1 text-xs leading-6 text-slate-500"
                        >
                            {{ subtitle }}
                        </p>
                    </div>

                    <StatusBadge
                        v-if="badgeLabel"
                        :label="badgeLabel"
                        :tone="badgeTone"
                    />
                </div>

                <div
                    v-if="$slots.meta"
                    class="mt-4 app-mobile-card__meta text-center"
                >
                    <slot name="meta" />
                </div>

                <div
                    v-if="$slots.footer"
                    class="mt-4"
                >
                    <slot name="footer" />
                </div>

                <div
                    v-if="$slots.actions"
                    class="mt-4 flex flex-wrap justify-center gap-2 [&>*]:min-h-11"
                >
                    <slot name="actions" />
                </div>
            </div>
        </div>
    </article>
</template>
