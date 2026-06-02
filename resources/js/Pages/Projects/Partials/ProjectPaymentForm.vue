<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    project: {
        type: Object,
        required: true,
    },
    stages: {
        type: Array,
        required: true,
    },
    claims: {
        type: Array,
        required: true,
    },
    paymentTypes: {
        type: Array,
        required: true,
    },
    paymentStatuses: {
        type: Array,
        required: true,
    },
    receiptsCount: {
        type: Number,
        default: 0,
    },
    submitLabel: {
        type: String,
        default: 'حفظ الدفعة',
    },
});

defineEmits(['submit']);

const amount = computed(() => Number(props.form.amount || 0));
const paidAmount = computed(() => Number(props.form.paid_amount || 0));
const remainingAmount = computed(() => Math.max(amount.value - paidAmount.value, 0));
const selectedClaim = computed(() => props.claims.find((claim) => Number(claim.id) === Number(props.form.claim_id)) ?? null);
const lastClaimId = ref(props.form.claim_id || '');
const claimSettlementTone = {
    due: 'text-sky-700',
    partially_paid: 'text-amber-700',
    paid: 'text-emerald-700',
    overdue: 'text-rose-700',
    draft: 'text-slate-700',
    cancelled: 'text-slate-500',
};

const percentagePreview = computed(() => {
    const projectPrice = Number(props.project.price || 0);

    if (Number(props.form.percentage || 0) > 0) {
        return Number(props.form.percentage).toFixed(2);
    }

    if (projectPrice <= 0 || amount.value <= 0) {
        return '0.00';
    }

    return ((amount.value / projectPrice) * 100).toFixed(2);
});

const formatProjectCurrency = (value) => formatCurrency(value, props.project.currency || 'EGP');

const handleClaimChange = () => {
    const claim = selectedClaim.value;

    if (!claim) {
        lastClaimId.value = '';
        return;
    }

    const claimChanged = String(lastClaimId.value || '') !== String(claim.id);

    if (claimChanged && !props.form.title) {
        props.form.title = claim.title;
    }

    if (claimChanged && (!props.form.amount || Number(props.form.amount) <= 0)) {
        props.form.amount = claim.suggested_amount;
    }

    if (claimChanged && !props.form.due_date && claim.due_date) {
        props.form.due_date = claim.due_date;
    }

    if (claimChanged && !props.form.payment_type && claim.payment_type) {
        props.form.payment_type = claim.payment_type;
    }

    lastClaimId.value = claim.id;
};
</script>

<template>
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="grid gap-4 lg:grid-cols-3">
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">المشروع</p>
                    <p class="mt-2 text-lg font-black text-slate-900">{{ project.name }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ project.client_name }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">قيمة المشروع</p>
                    <p class="mt-2 text-lg font-black text-slate-900" dir="ltr">{{ Number(project.price || 0).toFixed(2) }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">عدد الإيصالات الحالية</p>
                    <p class="mt-2 text-lg font-black text-slate-900">{{ receiptsCount }}</p>
                    <p v-if="receiptsCount" class="mt-2 text-xs text-amber-700">المبلغ المدفوع سيُحتسب من الإيصالات الحالية.</p>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div class="md:col-span-2">
                    <InputLabel for="claim_id" value="المطالبة المرتبطة" class="app-label" />
                    <select id="claim_id" v-model="form.claim_id" class="app-input" @change="handleClaimChange">
                        <option value="">بدون ربط بمطالبة محددة</option>
                        <option v-for="claim in claims" :key="claim.id" :value="claim.id">
                            {{ claim.claim_number }} - {{ claim.title }} - {{ claim.status_label }} - {{ formatProjectCurrency(claim.remaining_amount) }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.claim_id" />
                    <p v-if="!claims.length" class="mt-2 text-sm text-slate-500">
                        لا توجد مطالبات مفتوحة مرتبطة بهذا المشروع حاليًا. يمكنك حفظ الدفعة بدون مطالبة أو إنشاء/ربط مطالبة أولًا.
                    </p>
                </div>

                <div v-if="selectedClaim" class="md:col-span-2 rounded-3xl border border-teal-100 bg-teal-50/60 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-teal-800">المطالبة المختارة</p>
                            <p class="mt-2 text-lg font-black text-slate-900" dir="ltr">{{ selectedClaim.claim_number }}</p>
                            <p class="mt-2 font-semibold text-slate-800">{{ selectedClaim.title }}</p>
                            <p class="mt-2 text-sm text-slate-600">
                                الإصدار: {{ formatDate(selectedClaim.issue_date) }} | الاستحقاق: {{ formatDate(selectedClaim.due_date) }}
                            </p>
                            <p v-if="selectedClaim.schedule_title" class="mt-2 text-sm text-slate-600">
                                الدفعة العقدية: {{ selectedClaim.schedule_title }}
                                <span v-if="selectedClaim.payment_type_label">• {{ selectedClaim.payment_type_label }}</span>
                            </p>
                            <p v-if="selectedClaim.invoice_number" class="mt-2 text-sm text-slate-600" dir="ltr">
                                الفاتورة المرتبطة: {{ selectedClaim.invoice_number }}
                            </p>
                        </div>

                        <div class="min-w-[220px] rounded-3xl border border-white bg-white p-4 text-sm text-slate-700">
                            <p class="font-semibold text-slate-900">الملخص المالي للمطالبة</p>
                            <p class="mt-3">الإجمالي: <span class="font-bold">{{ formatProjectCurrency(selectedClaim.total) }}</span></p>
                            <p class="mt-2">المحصل: <span class="font-bold text-emerald-700">{{ formatProjectCurrency(selectedClaim.collected_amount) }}</span></p>
                            <p class="mt-2">المتبقي: <span class="font-bold text-amber-700">{{ formatProjectCurrency(selectedClaim.remaining_amount) }}</span></p>
                            <p class="mt-2">
                                الحالة:
                                <span class="font-bold" :class="claimSettlementTone[selectedClaim.status] || 'text-slate-700'">{{ selectedClaim.status_label }}</span>
                            </p>
                            <p class="mt-2 text-xs text-slate-500">
                                مصدر التحصيل الحالي: {{ selectedClaim.settlement_source === 'project_payments' ? 'دفعات المشروع' : (selectedClaim.settlement_source === 'invoice' ? 'الفاتورة المرتبطة' : 'المطالبة نفسها') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div>
                    <InputLabel for="title" value="عنوان الدفعة" class="app-label" />
                    <input id="title" v-model="form.title" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="project_stage_id" value="المرحلة المرتبطة" class="app-label" />
                    <select id="project_stage_id" v-model="form.project_stage_id" class="app-input">
                        <option value="">بدون مرحلة محددة</option>
                        <option v-for="stage in stages" :key="stage.id" :value="stage.id">{{ stage.name }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.project_stage_id" />
                </div>

                <div>
                    <InputLabel for="payment_type" value="نوع الدفعة" class="app-label" />
                    <select id="payment_type" v-model="form.payment_type" class="app-input">
                        <option value="">اختر النوع</option>
                        <option v-for="type in paymentTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.payment_type" />
                </div>

                <div>
                    <InputLabel for="status" value="حالة الدفعة" class="app-label" />
                    <select id="status" v-model="form.status" class="app-input">
                        <option value="">اختر الحالة</option>
                        <option v-for="status in paymentStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.status" />
                </div>

                <div>
                    <InputLabel for="amount" value="مبلغ الدفعة" class="app-label" />
                    <input id="amount" v-model="form.amount" type="number" min="0.01" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.amount" />
                </div>

                <div>
                    <InputLabel for="percentage" value="نسبة الدفعة من المشروع" class="app-label" />
                    <input id="percentage" v-model="form.percentage" type="number" min="0" max="100" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.percentage" />
                    <p class="mt-2 text-xs text-slate-500">المعاينة الحالية: {{ percentagePreview }}%</p>
                </div>

                <div>
                    <InputLabel for="due_date" value="تاريخ الاستحقاق" class="app-label" />
                    <input id="due_date" v-model="form.due_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.due_date" />
                </div>

                <div>
                    <InputLabel for="paid_date" value="تاريخ السداد الفعلي" class="app-label" />
                    <input id="paid_date" v-model="form.paid_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.paid_date" />
                </div>

                <div>
                    <InputLabel for="paid_amount" value="المبلغ المدفوع" class="app-label" />
                    <input
                        id="paid_amount"
                        v-model="form.paid_amount"
                        type="number"
                        min="0"
                        step="0.01"
                        class="app-input"
                        dir="ltr"
                        :disabled="receiptsCount > 0"
                    />
                    <InputError class="mt-2" :message="form.errors.paid_amount" />
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">المبلغ المتبقي</p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900" dir="ltr">
                        {{ remainingAmount.toFixed(2) }}
                    </p>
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
                    العودة إلى المشروع
                </Link>
            </div>
        </section>
    </form>
</template>
