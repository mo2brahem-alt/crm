<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { route } from '@/lib/route';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    studyFile: Object,
});

const watermarkText = computed(() => props.studyFile.watermark_lines.join(' • '));
const watermarkTiles = computed(() => Array.from({ length: 12 }, (_, index) => `${watermarkText.value} • ${index + 1}`));
const pdfSource = computed(() => props.studyFile.stream_url ? `${props.studyFile.stream_url}#toolbar=0&navpanes=0&scrollbar=0&view=FitH` : null);
</script>

<template>
    <Head :title="studyFile.title" />

    <div class="space-y-8" @contextmenu.prevent>
        <PageHeader
            eyebrow="ملفات دراسة المشروع"
            :title="studyFile.title"
            :description="studyFile.description || 'استخدم هذه الصفحة لقراءة الملف داخل البوابة. لا تظهر هنا أزرار تنزيل أو طباعة.'"
        >
            <template #actions>
                <Link :href="route('projects.show', studyFile.project.id)" class="app-button-secondary">العودة للمشروع</Link>
            </template>
        </PageHeader>

        <section class="app-surface overflow-hidden p-6 sm:p-8">
            <div class="mb-5 rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-7 text-amber-900">
                {{ studyFile.security_notice }}
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">المشروع</p>
                    <p class="mt-2 text-lg font-black text-slate-900">{{ studyFile.project.name }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">نوع الملف</p>
                    <p class="mt-2 text-lg font-black text-slate-900">{{ studyFile.mime_type }}</p>
                </div>
            </div>

            <div class="relative mt-6 overflow-hidden rounded-[2rem] border border-white/60 bg-slate-950/95 shadow-[0_30px_80px_-30px_rgba(15,23,42,0.55)]">
                <div class="pointer-events-none absolute inset-0 z-20 grid grid-cols-2 gap-10 p-8 md:grid-cols-3">
                    <div
                        v-for="tile in watermarkTiles"
                        :key="tile"
                        class="flex items-center justify-center rounded-3xl border border-white/10 bg-white/[0.02] px-4 py-8 text-center text-[11px] font-semibold leading-6 tracking-[0.18em] text-white/30"
                        style="transform: rotate(-24deg);"
                    >
                        {{ tile }}
                    </div>
                </div>

                <div class="min-h-[70vh] p-4 select-none">
                    <img
                        v-if="studyFile.preview_type === 'image' && studyFile.stream_url"
                        :src="studyFile.stream_url"
                        :alt="studyFile.title"
                        class="mx-auto max-h-[68vh] w-full rounded-[1.5rem] object-contain"
                        draggable="false"
                    />

                    <iframe
                        v-else-if="studyFile.preview_type === 'pdf' && pdfSource"
                        :src="pdfSource"
                        :title="studyFile.title"
                        class="h-[78vh] w-full rounded-[1.5rem] border border-white/10 bg-white"
                        referrerpolicy="no-referrer"
                    />

                    <EmptyState
                        v-else
                        title="المعاينة المباشرة غير متاحة لهذه الصيغة"
                        description="هذه الصيغة لا تُعرض داخل البوابة. استخدم PDF أو صورة إذا أردت إتاحة الملف للعميل للقراءة المباشرة."
                    />
                </div>
            </div>
        </section>
    </div>
</template>
