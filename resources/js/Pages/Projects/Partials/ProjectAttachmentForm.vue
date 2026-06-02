<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    project: {
        type: Object,
        required: true,
    },
    attachmentCategories: {
        type: Array,
        required: true,
    },
    currentAttachment: {
        type: Object,
        default: null,
    },
    submitLabel: {
        type: String,
        default: 'حفظ المرفق',
    },
});

defineEmits(['submit', 'file-change']);
</script>

<template>
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                <p class="text-sm font-semibold text-slate-600">
                    المشروع المرتبط
                </p>
                <p class="mt-2 text-lg font-black text-slate-900">
                    {{ project.name }}
                </p>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <InputLabel for="title" value="عنوان المرفق" class="app-label" />
                    <input id="title" v-model="form.title" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="category" value="تصنيف الملف" class="app-label" />
                    <select id="category" v-model="form.category" class="app-input">
                        <option value="">اختر التصنيف</option>
                        <option v-for="category in attachmentCategories" :key="category.value" :value="category.value">
                            {{ category.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.category" />
                </div>
            </div>

            <div>
                <InputLabel for="file" value="الملف" class="app-label" />
                <input
                    id="file"
                    type="file"
                    class="app-input file:me-4 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white"
                    @change="$emit('file-change', $event)"
                />
                <p class="mt-2 text-xs leading-6 text-slate-500">
                    الامتدادات المسموحة: JPG, JPEG, PNG, WEBP, SVG, PDF, DOC, DOCX, XLS, XLSX, ZIP, TXT. الحد الأقصى: 15 MB.
                </p>
                <InputError class="mt-2" :message="form.errors.file" />

                <div
                    v-if="currentAttachment"
                    class="mt-4 rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4"
                >
                    <p class="font-semibold text-slate-900">
                        الملف الحالي: {{ currentAttachment.file_name }}
                    </p>
                    <a
                        :href="currentAttachment.url"
                        target="_blank"
                        class="mt-2 inline-flex text-sm font-semibold text-teal-700 underline underline-offset-4"
                    >
                        عرض الملف الحالي
                    </a>
                </div>
            </div>

            <div>
                <InputLabel for="notes" value="ملاحظات" class="app-label" />
                <textarea id="notes" v-model="form.notes" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.notes" />
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <PrimaryButton class="app-button border-0 shadow-none" :disabled="form.processing">
                    {{ submitLabel }}
                </PrimaryButton>

                <Link :href="route('projects.show', project.id)" class="app-button-secondary">
                    العودة للمشروع
                </Link>
            </div>
        </section>
    </form>
</template>
