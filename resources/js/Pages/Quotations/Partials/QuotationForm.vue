<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import LineItemsEditor from '@/Components/LineItemsEditor.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps({
    form: { type: Object, required: true },
    clients: { type: Array, required: true },
    projects: { type: Array, required: true },
    changeRequests: { type: Array, required: true },
    quotationStatuses: { type: Array, required: true },
    projectCurrencies: { type: Array, required: true },
    submitLabel: { type: String, default: 'حفظ عرض السعر' },
});

defineEmits(['submit']);

const filteredProjects = computed(() => {
    if (!props.form.client_id) {
        return props.projects;
    }

    return props.projects.filter((project) => Number(project.client_id) === Number(props.form.client_id));
});

const filteredChangeRequests = computed(() => {
    if (props.form.project_id) {
        return props.changeRequests.filter((changeRequest) => Number(changeRequest.project_id) === Number(props.form.project_id));
    }

    if (props.form.client_id) {
        return props.changeRequests.filter((changeRequest) => Number(changeRequest.client_id) === Number(props.form.client_id));
    }

    return props.changeRequests;
});

const selectedProject = computed(() => props.projects.find((project) => Number(project.id) === Number(props.form.project_id)));
const selectedChangeRequest = computed(() => props.changeRequests.find((changeRequest) => Number(changeRequest.id) === Number(props.form.change_request_id)));
const selectedCurrencyLabel = computed(() => {
    return props.projectCurrencies.find((currency) => currency.value === props.form.currency)?.label || props.form.currency || 'EGP';
});

watch(
    () => props.form.client_id,
    (value) => {
        if (!value) {
            props.form.project_id = '';
            props.form.change_request_id = '';
            return;
        }

        const validProject = filteredProjects.value.some((project) => Number(project.id) === Number(props.form.project_id));

        if (!validProject) {
            props.form.project_id = '';
            props.form.change_request_id = '';
        }
    },
);

watch(
    () => props.form.project_id,
    () => {
        const validChangeRequest = filteredChangeRequests.value.some((changeRequest) => Number(changeRequest.id) === Number(props.form.change_request_id));

        if (!validChangeRequest) {
            props.form.change_request_id = '';
        }

        if (selectedProject.value?.currency) {
            props.form.currency = selectedProject.value.currency;
        }
    },
);

const subtotal = computed(() => props.form.items.reduce((sum, item) => sum + (Number(item.quantity || 0) * Number(item.unit_price || 0)), 0));
const total = computed(() => Math.max(subtotal.value - Number(props.form.discount || 0) + Number(props.form.tax || 0), 0));
</script>

<template>
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <InputLabel for="client_id" value="العميل" class="app-label" />
                    <select id="client_id" v-model="form.client_id" class="app-input">
                        <option value="">اختر العميل</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.client_id" />
                </div>

                <div>
                    <InputLabel for="project_id" value="المشروع" class="app-label" />
                    <select id="project_id" v-model="form.project_id" class="app-input">
                        <option value="">بدون مشروع مرتبط</option>
                        <option v-for="project in filteredProjects" :key="project.id" :value="project.id">{{ project.name }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.project_id" />
                </div>

                <div>
                    <InputLabel for="change_request_id" value="طلب التغيير" class="app-label" />
                    <select id="change_request_id" v-model="form.change_request_id" class="app-input">
                        <option value="">بدون طلب تغيير</option>
                        <option v-for="changeRequest in filteredChangeRequests" :key="changeRequest.id" :value="changeRequest.id">
                            {{ changeRequest.cr_number }} - {{ changeRequest.title }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.change_request_id" />
                </div>

                <div>
                    <InputLabel for="quotation_number" value="رقم عرض السعر" class="app-label" />
                    <input id="quotation_number" v-model="form.quotation_number" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.quotation_number" />
                </div>

                <div class="xl:col-span-2">
                    <InputLabel for="title" value="عنوان عرض السعر" class="app-label" />
                    <input id="title" v-model="form.title" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="status" value="الحالة" class="app-label" />
                    <select id="status" v-model="form.status" class="app-input">
                        <option value="">اختر الحالة</option>
                        <option v-for="status in quotationStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.status" />
                </div>

                <div>
                    <InputLabel for="currency" value="العملة" class="app-label" />
                    <select id="currency" v-model="form.currency" class="app-input">
                        <option value="">اختر العملة</option>
                        <option v-for="currency in projectCurrencies" :key="currency.value" :value="currency.value">{{ currency.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.currency" />
                </div>

                <div>
                    <InputLabel for="issue_date" value="تاريخ الإصدار" class="app-label" />
                    <input id="issue_date" v-model="form.issue_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.issue_date" />
                </div>

                <div>
                    <InputLabel for="valid_until" value="تاريخ انتهاء الصلاحية" class="app-label" />
                    <input id="valid_until" v-model="form.valid_until" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.valid_until" />
                </div>

                <div>
                    <InputLabel for="execution_period" value="مدة التنفيذ" class="app-label" />
                    <input id="execution_period" v-model="form.execution_period" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.execution_period" />
                </div>

                <div>
                    <InputLabel for="payment_terms" value="شروط الدفع" class="app-label" />
                    <input id="payment_terms" v-model="form.payment_terms" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.payment_terms" />
                </div>
            </div>

            <div v-if="selectedProject || selectedChangeRequest" class="grid gap-4 md:grid-cols-2">
                <div v-if="selectedProject" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">المشروع المحدد</p>
                    <p class="mt-2 font-bold text-slate-900">{{ selectedProject.name }}</p>
                    <p class="mt-2 text-sm text-slate-500">{{ selectedProject.status_label }}</p>
                    <p class="mt-2 text-sm text-slate-500">عملة المشروع الافتراضية: {{ selectedProject.currency || 'EGP' }}</p>
                </div>

                <div v-if="selectedChangeRequest" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">طلب التغيير المحدد</p>
                    <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ selectedChangeRequest.cr_number }}</p>
                    <p class="mt-2 text-sm text-slate-500">{{ selectedChangeRequest.status_label }}</p>
                </div>
            </div>

            <div>
                <InputLabel for="description" value="الوصف" class="app-label" />
                <textarea id="description" v-model="form.description" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div>
                <InputLabel for="notes" value="ملاحظات" class="app-label" />
                <textarea id="notes" v-model="form.notes" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.notes" />
            </div>

            <div>
                <InputLabel for="terms" value="الشروط والأحكام" class="app-label" />
                <textarea id="terms" v-model="form.terms" rows="5" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.terms" />
            </div>
        </section>

        <LineItemsEditor :items="form.items" :errors="form.errors" />

        <section class="app-surface space-y-6 p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <InputLabel for="discount" value="الخصم" class="app-label" />
                    <input id="discount" v-model="form.discount" type="number" min="0" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.discount" />
                </div>

                <div>
                    <InputLabel for="tax" value="الضريبة" class="app-label" />
                    <input id="tax" v-model="form.tax" type="number" min="0" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.tax" />
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">المجموع الفرعي</p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ subtotal.toFixed(2) }}</p>
                    <p class="mt-2 text-xs font-semibold text-slate-500">{{ selectedCurrencyLabel }}</p>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">الإجمالي</p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ total.toFixed(2) }}</p>
                    <p class="mt-2 text-xs font-semibold text-slate-500">{{ selectedCurrencyLabel }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <PrimaryButton class="app-button border-0 shadow-none" :disabled="form.processing">
                    {{ submitLabel }}
                </PrimaryButton>
                <Link :href="route('quotations.index')" class="app-button-secondary">إلغاء</Link>
            </div>
        </section>
    </form>
</template>
