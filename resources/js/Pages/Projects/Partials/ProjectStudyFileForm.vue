<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { formatFileSize } from '@/lib/formatters';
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
    visibilityTypes: {
        type: Array,
        required: true,
    },
    currentStudyFile: {
        type: Object,
        default: null,
    },
    submitLabel: {
        type: String,
        default: 'حفظ ملف الدراسة',
    },
});

defineEmits(['submit', 'file-change']);
</script>

<template>
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                <p class="text-sm font-semibold text-slate-600">المشروع المرتبط</p>
                <p class="mt-2 text-lg font-black text-slate-900">{{ project.name }}</p>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <InputLabel for="title" value="عنوان ملف الدراسة" class="app-label" />
                    <input id="title" v-model="form.title" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="sort_order" value="ترتيب العرض" class="app-label" />
                    <input id="sort_order" v-model="form.sort_order" type="number" min="0" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.sort_order" />
                </div>
            </div>

            <div>
                <InputLabel for="description" value="وصف مختصر" class="app-label" />
                <textarea id="description" v-model="form.description" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <InputLabel for="visibility_type" value="نوع الظهور" class="app-label" />
                    <select id="visibility_type" v-model="form.visibility_type" class="app-input">
                        <option value="">اختر نوع الظهور</option>
                        <option v-for="option in visibilityTypes" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.visibility_type" />
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <label class="flex items-start gap-3">
                        <input v-model="form.is_client_viewable" type="checkbox" class="mt-1 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900" />
                        <span class="space-y-1">
                            <span class="block text-sm font-semibold text-slate-900">إتاحة الملف للعميل</span>
                            <span class="block text-sm leading-6 text-slate-600">
                                فعّل هذا الخيار إذا كان الملف PDF أو صورة وتريد أن يظهر للعميل داخل البوابة للقراءة فقط.
                            </span>
                        </span>
                    </label>
                    <InputError class="mt-2" :message="form.errors.is_client_viewable" />
                </div>
            </div>

            <div>
                <InputLabel for="file" value="ملف الدراسة" class="app-label" />
                <input
                    id="file"
                    type="file"
                    class="app-input file:me-4 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white"
                    @change="$emit('file-change', $event)"
                />
                <p class="mt-2 text-xs leading-6 text-slate-500">
                    الامتدادات المسموحة: PDF, JPG, JPEG, PNG, WEBP, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT. الحد الأقصى: 20 MB. معاينة العميل متاحة لملفات PDF والصور فقط.
                </p>
                <InputError class="mt-2" :message="form.errors.file" />

                <div
                    v-if="currentStudyFile"
                    class="mt-4 rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4"
                >
                    <p class="font-semibold text-slate-900">
                        الملف الحالي: {{ currentStudyFile.original_file_name }}
                    </p>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ currentStudyFile.mime_type }} • {{ formatFileSize(currentStudyFile.file_size) }}
                    </p>
                    <Link
                        :href="currentStudyFile.viewer_url"
                        class="mt-3 inline-flex text-sm font-semibold text-teal-700 underline underline-offset-4"
                    >
                        استعراض الملف الحالي
                    </Link>
                </div>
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
