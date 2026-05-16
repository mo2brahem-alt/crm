<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { formatFileSize } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    projects: {
        type: Array,
        required: true,
    },
    requestTypes: {
        type: Array,
        required: true,
    },
    requestedByOptions: {
        type: Array,
        required: true,
    },
    executionContexts: {
        type: Array,
        required: true,
    },
    changeRequestStatuses: {
        type: Array,
        required: true,
    },
    existingAttachments: {
        type: Array,
        default: () => [],
    },
    submitLabel: {
        type: String,
        default: 'حفظ طلب التغيير',
    },
    mode: {
        type: String,
        default: 'internal',
    },
    selectedProject: {
        type: Object,
        default: null,
    },
    cancelUrl: {
        type: String,
        default: '',
    },
});

defineEmits(['submit']);

const isPortalMode = computed(() => props.mode === 'client');
const isEditMode = computed(() => Boolean(props.form.id));
const selectedProject = computed(() =>
    props.selectedProject ?? props.projects.find((project) => Number(project.id) === Number(props.form.project_id)) ?? null,
);
const profit = computed(() => Number(props.form.selling_price || 0) - Number(props.form.cost || 0));
const profitPercentage = computed(() => {
    const sellingPrice = Number(props.form.selling_price || 0);

    if (sellingPrice <= 0) {
        return 0;
    }

    return (profit.value / sellingPrice) * 100;
});
const cancelHref = computed(() => props.cancelUrl || route('change-requests.index'));

const setAttachments = (event) => {
    props.form.attachments = Array.from(event.target.files ?? []);
};

const deleteAttachment = (attachment) => {
    if (!window.confirm(`هل تريد حذف المرفق ${attachment.title}؟`)) {
        return;
    }

    router.delete(attachment.delete_url, {
        preserveScroll: true,
    });
};
</script>

<template>
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div v-if="isPortalMode && selectedProject" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-5">
                <p class="text-sm font-semibold text-slate-500">المشروع المرتبط بالطلب</p>
                <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">{{ selectedProject.name }}</h2>
                        <p class="mt-2 text-sm text-slate-600">{{ selectedProject.client_name }}</p>
                    </div>
                    <div class="rounded-2xl bg-white px-4 py-2 text-sm font-semibold text-slate-700">
                        {{ selectedProject.status_label }}
                    </div>
                </div>
                <p class="mt-4 text-sm leading-7 text-slate-600">
                    اكتب المهمة أو التعديل المطلوب بوضوح، وسيتم تسجيله كطلب تغيير (CR) رسمي على هذا المشروع، ثم تصلك التحديثات عند المراجعة والاعتماد وتقدم التنفيذ.
                </p>
            </div>

            <div v-if="!isPortalMode" class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                <div class="xl:col-span-2">
                    <InputLabel for="project_id" value="المشروع" class="app-label" />
                    <select id="project_id" v-model="form.project_id" class="app-input" :disabled="isEditMode">
                        <option value="">اختر المشروع</option>
                        <option v-for="project in projects" :key="project.id" :value="project.id">
                            {{ project.name }} - {{ project.client_name }}
                        </option>
                    </select>
                    <p v-if="isEditMode" class="mt-2 text-xs text-slate-500">المشروع يصبح ثابتًا بعد إنشاء طلب التغيير للحفاظ على الترابط المالي والإداري.</p>
                    <InputError class="mt-2" :message="form.errors.project_id" />
                </div>

                <div>
                    <InputLabel for="cr_number" value="رقم CR" class="app-label" />
                    <input id="cr_number" v-model="form.cr_number" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.cr_number" />
                </div>

                <div>
                    <InputLabel for="request_date" value="تاريخ الطلب" class="app-label" />
                    <input id="request_date" v-model="form.request_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.request_date" />
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                <div class="xl:col-span-2">
                    <InputLabel for="title" value="عنوان الطلب" class="app-label" />
                    <input id="title" v-model="form.title" type="text" class="app-input" placeholder="مثال: تعديل شاشة التقارير أو إضافة مهمة جديدة" />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="request_type" value="نوع الطلب" class="app-label" />
                    <select id="request_type" v-model="form.request_type" class="app-input">
                        <option value="">اختر النوع</option>
                        <option v-for="option in requestTypes" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.request_type" />
                </div>

                <div>
                    <InputLabel for="execution_context" value="سياق التنفيذ" class="app-label" />
                    <select id="execution_context" v-model="form.execution_context" class="app-input">
                        <option value="">اختر السياق</option>
                        <option v-for="option in executionContexts" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.execution_context" />
                </div>

                <div v-if="!isPortalMode">
                    <InputLabel for="requested_by" value="مقدم الطلب" class="app-label" />
                    <select id="requested_by" v-model="form.requested_by" class="app-input">
                        <option value="">اختر الجهة</option>
                        <option v-for="option in requestedByOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.requested_by" />
                </div>

                <div v-if="!isPortalMode">
                    <InputLabel for="status" value="الحالة" class="app-label" />
                    <select id="status" v-model="form.status" class="app-input">
                        <option value="">اختر الحالة</option>
                        <option v-for="option in changeRequestStatuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.status" />
                </div>
            </div>

            <div v-if="selectedProject && !isPortalMode" class="grid gap-4 md:grid-cols-2">
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">حالة المشروع الحالية</p>
                    <p class="mt-2 font-bold text-slate-900">{{ selectedProject.status_label }}</p>
                    <p class="mt-2 text-sm text-slate-500">{{ selectedProject.client_name }}</p>
                </div>

                <label v-if="selectedProject.is_closed_like" class="flex items-start gap-3 rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4">
                    <input v-model="form.reopen_project" type="checkbox" class="mt-1 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900" />
                    <span class="text-sm leading-6 text-amber-900">
                        المشروع في حالة مغلقة أو مسلّمة حاليًا. فعّل هذا الخيار فقط إذا أردت إعادة فتحه يدويًا مع هذا الطلب.
                    </span>
                </label>
            </div>

            <div>
                <InputLabel for="description" value="الوصف" class="app-label" />
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="6"
                    class="app-input resize-y"
                    :placeholder="isPortalMode ? 'اشرح المهمة المطلوبة أو التعديل المراد تنفيذه على المشروع، مع أي تفاصيل تساعد الفريق على تنفيذها بدقة.' : 'أضف وصفًا تفصيليًا لطلب التغيير.'"
                />
                <InputError class="mt-2" :message="form.errors.description" />
            </div>
        </section>

        <section v-if="!isPortalMode" class="app-surface space-y-6 p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-5">
                <div>
                    <InputLabel for="cost" value="التكلفة" class="app-label" />
                    <input id="cost" v-model="form.cost" type="number" min="0" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.cost" />
                </div>

                <div>
                    <InputLabel for="selling_price" value="سعر البيع" class="app-label" />
                    <input id="selling_price" v-model="form.selling_price" type="number" min="0" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.selling_price" />
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">الربح</p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ profit.toFixed(2) }}</p>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">نسبة الربح</p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ profitPercentage.toFixed(2) }}%</p>
                </div>

                <div>
                    <InputLabel for="progress_percentage" value="نسبة الإنجاز" class="app-label" />
                    <input id="progress_percentage" v-model="form.progress_percentage" type="number" min="0" max="100" step="1" class="app-input" dir="ltr" />
                    <p class="mt-2 text-xs text-slate-500">تظهر للعميل داخل بوابته عند متابعة الطلب.</p>
                    <InputError class="mt-2" :message="form.errors.progress_percentage" />
                </div>

                <div>
                    <InputLabel for="estimated_delivery_date" value="التسليم المتوقع" class="app-label" />
                    <input id="estimated_delivery_date" v-model="form.estimated_delivery_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.estimated_delivery_date" />
                </div>

                <div>
                    <InputLabel for="actual_delivery_date" value="التسليم الفعلي" class="app-label" />
                    <input id="actual_delivery_date" v-model="form.actual_delivery_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.actual_delivery_date" />
                </div>
            </div>

            <div>
                <InputLabel for="notes" value="ملاحظات داخلية" class="app-label" />
                <textarea id="notes" v-model="form.notes" rows="4" class="app-input resize-y" placeholder="هذه الملاحظات داخلية ولا تُعرض للعميل." />
                <InputError class="mt-2" :message="form.errors.notes" />
            </div>
        </section>

        <section class="app-surface space-y-6 p-6 sm:p-8">
            <div>
                <InputLabel for="attachments" value="المرفقات" class="app-label" />
                <input
                    id="attachments"
                    type="file"
                    multiple
                    class="app-input file:ml-4 file:rounded-2xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white"
                    @change="setAttachments"
                />
                <p class="mt-2 text-xs leading-6 text-slate-500">
                    الامتدادات المسموحة: PDF, DOC, DOCX, XLS, XLSX, CSV, TXT, ZIP, JPG, PNG, WEBP, SVG. الحد الأقصى للملف الواحد 10MB.
                </p>
                <InputError class="mt-2" :message="form.errors.attachments" />
                <InputError class="mt-2" :message="form.errors['attachments.0']" />
            </div>

            <div v-if="form.attachments?.length" class="grid gap-3 md:grid-cols-2">
                <div v-for="file in form.attachments" :key="file.name + file.size" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <p class="font-semibold text-slate-900">{{ file.name }}</p>
                    <p class="mt-1 text-slate-500">{{ formatFileSize(file.size) }}</p>
                </div>
            </div>

            <div v-if="existingAttachments.length" class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-base font-bold text-slate-900">المرفقات الحالية</h3>
                    <span class="text-sm text-slate-500">{{ existingAttachments.length }} ملف</span>
                </div>

                <div class="grid gap-3 md:grid-cols-2">
                    <article v-for="attachment in existingAttachments" :key="attachment.id" class="rounded-3xl border border-slate-200 bg-white p-4">
                        <p class="font-semibold text-slate-900">{{ attachment.title }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ attachment.file_name }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ formatFileSize(attachment.file_size) }}</p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a :href="attachment.url" target="_blank" class="app-button-secondary px-3 py-2">عرض</a>
                            <button
                                v-if="!isPortalMode"
                                type="button"
                                class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                @click="deleteAttachment(attachment)"
                            >
                                حذف
                            </button>
                        </div>
                    </article>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <PrimaryButton class="app-button border-0 shadow-none" :disabled="form.processing">
                    {{ submitLabel }}
                </PrimaryButton>
                <Link :href="cancelHref" class="app-button-secondary">إلغاء</Link>
            </div>
        </section>
    </form>
</template>
