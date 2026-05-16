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
    stageStatuses: {
        type: Array,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'حفظ المرحلة',
    },
});

defineEmits(['submit']);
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
                    <InputLabel for="name" value="اسم المرحلة" class="app-label" />
                    <input id="name" v-model="form.name" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="status" value="حالة المرحلة" class="app-label" />
                    <select id="status" v-model="form.status" class="app-input">
                        <option value="">اختر الحالة</option>
                        <option v-for="status in stageStatuses" :key="status.value" :value="status.value">
                            {{ status.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.status" />
                </div>

                <div>
                    <InputLabel for="start_date" value="تاريخ البداية" class="app-label" />
                    <input id="start_date" v-model="form.start_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.start_date" />
                </div>

                <div>
                    <InputLabel for="expected_end_date" value="تاريخ النهاية المتوقع" class="app-label" />
                    <input id="expected_end_date" v-model="form.expected_end_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.expected_end_date" />
                </div>

                <div>
                    <InputLabel for="actual_completion_date" value="تاريخ التنفيذ الفعلي" class="app-label" />
                    <input id="actual_completion_date" v-model="form.actual_completion_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.actual_completion_date" />
                </div>

                <div>
                    <InputLabel for="sort_order" value="ترتيب المرحلة" class="app-label" />
                    <input id="sort_order" v-model="form.sort_order" type="number" min="1" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.sort_order" />
                </div>

                <div class="md:col-span-2">
                    <InputLabel for="progress_percentage" value="نسبة الإنجاز" class="app-label" />
                    <input
                        id="progress_percentage"
                        v-model="form.progress_percentage"
                        type="number"
                        min="0"
                        max="100"
                        class="app-input"
                        dir="ltr"
                    />
                    <InputError class="mt-2" :message="form.errors.progress_percentage" />
                </div>
            </div>

            <div>
                <InputLabel for="description" value="وصف المرحلة" class="app-label" />
                <textarea id="description" v-model="form.description" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.description" />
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
