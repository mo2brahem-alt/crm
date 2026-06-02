<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    form: { type: Object, required: true },
    clients: { type: Array, required: true },
    quotations: { type: Array, required: true },
    contractStatuses: { type: Array, required: true },
    contractPaymentTypes: { type: Array, required: true },
    contractPaymentScheduleStatuses: { type: Array, required: true },
    projectCurrencies: { type: Array, required: true },
    submitLabel: { type: String, default: 'حفظ العقد' },
});

defineEmits(['submit']);

const filteredQuotations = computed(() => {
    if (!props.form.client_id) {
        return props.quotations;
    }

    return props.quotations.filter((quotation) => Number(quotation.client_id) === Number(props.form.client_id));
});

const selectedQuotation = computed(() => props.quotations.find((quotation) => Number(quotation.id) === Number(props.form.quotation_id)));
const selectedCurrencyLabel = computed(() => {
    return props.projectCurrencies.find((currency) => currency.value === props.form.currency)?.label || props.form.currency || 'EGP';
});

watch(
    () => props.form.client_id,
    () => {
        const validQuotation = filteredQuotations.value.some((quotation) => Number(quotation.id) === Number(props.form.quotation_id));

        if (!validQuotation) {
            props.form.quotation_id = '';
        }
    },
);

watch(
    () => props.form.quotation_id,
    (value) => {
        const quotation = props.quotations.find((item) => Number(item.id) === Number(value));

        if (!quotation) {
            return;
        }

        props.form.client_id = quotation.client_id;

        if (!props.form.title) {
            props.form.title = quotation.title || '';
        }

        if (!props.form.description) {
            props.form.description = quotation.description || '';
        }

        if (!Number(props.form.total_amount || 0)) {
            props.form.total_amount = Number(quotation.total || 0);
        }

        if (quotation.currency) {
            props.form.currency = quotation.currency;
        }

        if (!props.form.terms) {
            props.form.terms = quotation.terms || '';
        }

        if (!props.form.payment_terms) {
            props.form.payment_terms = quotation.payment_terms || '';
        }

        if (!props.form.payment_schedules.length) {
            addSchedule();
        }
    },
);

const addSchedule = () => {
    props.form.payment_schedules.push({
        title: '',
        description: '',
        payment_type: 'advance',
        amount: 0,
        percentage: null,
        due_date: props.form.contract_date || '',
        sort_order: props.form.payment_schedules.length + 1,
        status: 'draft',
        notes: '',
    });
};

const removeSchedule = (index) => {
    if (props.form.payment_schedules.length === 1) {
        props.form.payment_schedules.splice(index, 1, {
            title: '',
            description: '',
            payment_type: 'advance',
            amount: 0,
            percentage: null,
            due_date: props.form.contract_date || '',
            sort_order: 1,
            status: 'draft',
            notes: '',
        });

        return;
    }

    props.form.payment_schedules.splice(index, 1);
    props.form.payment_schedules.forEach((schedule, scheduleIndex) => {
        schedule.sort_order = scheduleIndex + 1;
    });
};

const schedulePreviewAmount = (schedule) => {
    const amount = Number(schedule.amount || 0);

    if (amount > 0) {
        return amount;
    }

    const percentage = Number(schedule.percentage || 0);
    const total = Number(props.form.total_amount || 0);

    return percentage > 0 && total > 0 ? (total * percentage) / 100 : 0;
};

const scheduledTotal = computed(() => props.form.payment_schedules.reduce((sum, schedule) => sum + schedulePreviewAmount(schedule), 0));
const remainingAmount = computed(() => Number(props.form.total_amount || 0) - scheduledTotal.value);
</script>

<template>
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-7 text-slate-700">
                لإدخال العقود القديمة بأثر رجعي، اضبط تاريخ العقد وتاريخ البداية وحالة العقد قبل الحفظ.
                عند حفظ العقد بحالة تم الاعتماد أو منتهي سيستخدم النظام هذه التواريخ كأساس لإنشاء المطالبات والفواتير والمشروع بتاريخ تاريخي مناسب بدل تاريخ اليوم.
            </div>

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
                    <InputLabel for="quotation_id" value="عرض السعر المقبول" class="app-label" />
                    <select id="quotation_id" v-model="form.quotation_id" class="app-input">
                        <option value="">اختر عرض السعر</option>
                        <option v-for="quotation in filteredQuotations" :key="quotation.id" :value="quotation.id">
                            {{ quotation.quotation_number }} - {{ quotation.title }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.quotation_id" />
                </div>

                <div>
                    <InputLabel for="contract_number" value="رقم العقد" class="app-label" />
                    <input id="contract_number" v-model="form.contract_number" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.contract_number" />
                </div>

                <div>
                    <InputLabel for="status" value="الحالة" class="app-label" />
                    <select id="status" v-model="form.status" class="app-input">
                        <option value="">اختر الحالة</option>
                        <option v-for="status in contractStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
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

                <div class="xl:col-span-2">
                    <InputLabel for="title" value="عنوان العقد" class="app-label" />
                    <input id="title" v-model="form.title" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="contract_date" value="تاريخ العقد" class="app-label" />
                    <input id="contract_date" v-model="form.contract_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.contract_date" />
                </div>

                <div>
                    <InputLabel for="total_amount" value="إجمالي العقد" class="app-label" />
                    <input id="total_amount" v-model="form.total_amount" type="number" min="0" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.total_amount" />
                </div>

                <div>
                    <InputLabel for="start_date" value="تاريخ البداية" class="app-label" />
                    <input id="start_date" v-model="form.start_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.start_date" />
                </div>

                <div>
                    <InputLabel for="expected_end_date" value="النهاية المتوقعة" class="app-label" />
                    <input id="expected_end_date" v-model="form.expected_end_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.expected_end_date" />
                </div>
            </div>

            <div v-if="selectedQuotation" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                <p class="text-sm font-semibold text-slate-600">عرض السعر المرتبط</p>
                <p class="mt-2 font-bold text-slate-900">
                    {{ selectedQuotation.quotation_number }} - {{ selectedQuotation.title }}
                </p>
                <p class="mt-2 text-sm text-slate-500">
                    الحالة: {{ selectedQuotation.status_label }} • الإجمالي: {{ Number(selectedQuotation.total || 0).toFixed(2) }} {{ selectedQuotation.currency_label || selectedQuotation.currency || 'EGP' }}
                </p>
                <p class="mt-2 text-sm text-slate-500">عملة العقد الحالية: {{ selectedCurrencyLabel }}</p>
            </div>

            <div>
                <InputLabel for="description" value="وصف العقد" class="app-label" />
                <textarea id="description" v-model="form.description" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.description" />
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <InputLabel for="payment_terms" value="شروط الدفع" class="app-label" />
                    <textarea id="payment_terms" v-model="form.payment_terms" rows="4" class="app-input resize-y" />
                    <InputError class="mt-2" :message="form.errors.payment_terms" />
                </div>

                <div>
                    <InputLabel for="terms" value="الشروط والأحكام" class="app-label" />
                    <textarea id="terms" v-model="form.terms" rows="4" class="app-input resize-y" />
                    <InputError class="mt-2" :message="form.errors.terms" />
                </div>
            </div>

            <div>
                <InputLabel for="notes" value="ملاحظات" class="app-label" />
                <textarea id="notes" v-model="form.notes" rows="3" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.notes" />
            </div>
        </section>

        <section class="app-surface p-6 sm:p-8">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-black text-slate-900">دفعات العقد</h2>
                    <p class="mt-2 text-sm text-slate-600">هذه الدفعات هي المصدر الأساسي لإنشاء المطالبات والفواتير تلقائيًا عند اعتماد العقد.</p>
                </div>

                <button type="button" class="app-button" @click="addSchedule">
                    <Plus class="h-4 w-4" />
                    إضافة دفعة
                </button>
            </div>

            <div class="mt-6 space-y-4">
                <article
                    v-for="(schedule, index) in form.payment_schedules"
                    :key="schedule.id ?? index"
                    class="rounded-3xl border border-slate-200 bg-slate-50 p-4"
                >
                    <div class="grid gap-4 xl:grid-cols-[1.1fr,1fr,0.8fr,0.8fr,0.8fr,0.8fr,0.8fr,auto]">
                        <div>
                            <label class="app-label">عنوان الدفعة</label>
                            <input v-model="schedule.title" type="text" class="app-input" />
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.title`]" />
                        </div>

                        <div>
                            <label class="app-label">الوصف</label>
                            <input v-model="schedule.description" type="text" class="app-input" />
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.description`]" />
                        </div>

                        <div>
                            <label class="app-label">نوع الدفعة</label>
                            <select v-model="schedule.payment_type" class="app-input">
                                <option v-for="type in contractPaymentTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.payment_type`]" />
                        </div>

                        <div>
                            <label class="app-label">المبلغ</label>
                            <input v-model="schedule.amount" type="number" min="0" step="0.01" class="app-input" dir="ltr" />
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.amount`]" />
                        </div>

                        <div>
                            <label class="app-label">النسبة %</label>
                            <input v-model="schedule.percentage" type="number" min="0" max="100" step="0.01" class="app-input" dir="ltr" />
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.percentage`]" />
                        </div>

                        <div>
                            <label class="app-label">الاستحقاق</label>
                            <input v-model="schedule.due_date" type="date" class="app-input" />
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.due_date`]" />
                        </div>

                        <div>
                            <label class="app-label">الحالة</label>
                            <select v-model="schedule.status" class="app-input">
                                <option v-for="status in contractPaymentScheduleStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.status`]" />
                        </div>

                        <div class="flex items-end">
                            <button type="button" class="inline-flex h-11 items-center justify-center rounded-2xl border border-rose-200 px-4 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="removeSchedule(index)">
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 md:grid-cols-[0.6fr,1fr]">
                        <div>
                            <label class="app-label">الترتيب</label>
                            <input v-model="schedule.sort_order" type="number" min="1" step="1" class="app-input" dir="ltr" />
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.sort_order`]" />
                        </div>

                        <div>
                            <label class="app-label">ملاحظات</label>
                            <input v-model="schedule.notes" type="text" class="app-input" />
                            <InputError class="mt-2" :message="form.errors[`payment_schedules.${index}.notes`]" />
                        </div>
                    </div>

                    <div class="mt-4 rounded-2xl border border-white bg-white px-4 py-3 text-sm text-slate-700">
                        قيمة الدفعة المتوقعة:
                        <span class="font-bold" dir="ltr">{{ schedulePreviewAmount(schedule).toFixed(2) }}</span>
                        <span class="ms-2 text-xs font-semibold text-slate-500">{{ selectedCurrencyLabel }}</span>
                    </div>
                </article>
            </div>
        </section>

        <section class="app-surface p-6 sm:p-8">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">إجمالي العقد</p>
                    <p class="mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ Number(form.total_amount || 0).toFixed(2) }}</p>
                    <p class="mt-2 text-xs font-semibold text-slate-500">{{ selectedCurrencyLabel }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">إجمالي الدفعات</p>
                    <p class="mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ scheduledTotal.toFixed(2) }}</p>
                    <p class="mt-2 text-xs font-semibold text-slate-500">{{ selectedCurrencyLabel }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">الفرق</p>
                    <p class="mt-3 text-2xl font-black" :class="Math.abs(remainingAmount) < 0.01 ? 'text-emerald-700' : 'text-amber-700'" dir="ltr">
                        {{ remainingAmount.toFixed(2) }}
                    </p>
                    <p class="mt-2 text-xs font-semibold text-slate-500">{{ selectedCurrencyLabel }}</p>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <PrimaryButton class="app-button border-0 shadow-none" :disabled="form.processing">
                    {{ submitLabel }}
                </PrimaryButton>
                <Link :href="route('contracts.index')" class="app-button-secondary">إلغاء</Link>
            </div>
        </section>
    </form>
</template>
