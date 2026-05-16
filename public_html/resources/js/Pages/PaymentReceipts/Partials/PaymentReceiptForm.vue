<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    project: {
        type: Object,
        required: true,
    },
    payment: {
        type: Object,
        required: true,
    },
    claim: {
        type: Object,
        default: null,
    },
    invoice: {
        type: Object,
        default: null,
    },
    companyAccounts: {
        type: Array,
        required: true,
    },
    paymentMethods: {
        type: Array,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'حفظ الإيصال',
    },
});

defineEmits(['submit']);

const selectedCompanyAccount = computed(() => props.companyAccounts.find((account) => Number(account.id) === Number(props.form.company_account_id)) || null);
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
                    <p class="text-sm font-semibold text-slate-600">الدفعة المرتبطة</p>
                    <p class="mt-2 text-lg font-black text-slate-900">{{ payment.title }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ payment.stage_name || 'غير مرتبطة بمرحلة' }}</p>
                </div>
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">المبلغ المتبقي</p>
                    <p class="mt-2 text-lg font-black text-slate-900" dir="ltr">{{ formatCurrency(payment.remaining_amount || 0, project.currency || 'EGP') }}</p>
                </div>
            </div>

            <div v-if="claim || invoice" class="grid gap-4 lg:grid-cols-2">
                <div v-if="claim" class="rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">المطالبة المرتبطة</p>
                    <p class="mt-2 text-lg font-black text-slate-900" dir="ltr">{{ claim.claim_number }}</p>
                    <p class="mt-2 text-sm text-slate-600">{{ claim.title }}</p>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ claim.status_label }} • المحصل {{ formatCurrency(claim.paid_amount || 0, project.currency || 'EGP') }} • المتبقي {{ formatCurrency(claim.remaining_amount || 0, project.currency || 'EGP') }}
                    </p>
                </div>

                <div v-if="invoice" class="rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">الفاتورة المرتبطة</p>
                    <p class="mt-2 text-lg font-black text-slate-900" dir="ltr">{{ invoice.invoice_number }}</p>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ invoice.status_label }} • المدفوع {{ formatCurrency(invoice.paid_amount || 0, project.currency || 'EGP') }} • المتبقي {{ formatCurrency(invoice.due_amount || 0, project.currency || 'EGP') }}
                    </p>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <InputLabel for="receipt_number" value="رقم الإيصال" class="app-label" />
                    <input id="receipt_number" v-model="form.receipt_number" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.receipt_number" />
                </div>

                <div>
                    <InputLabel for="receipt_date" value="تاريخ الإيصال" class="app-label" />
                    <input id="receipt_date" v-model="form.receipt_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.receipt_date" />
                </div>

                <div>
                    <InputLabel for="amount_received" value="المبلغ المستلم" class="app-label" />
                    <input id="amount_received" v-model="form.amount_received" type="number" min="0.01" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.amount_received" />
                </div>

                <div>
                    <InputLabel for="company_account_id" value="حساب الشركة المستلم" class="app-label" />
                    <select id="company_account_id" v-model="form.company_account_id" class="app-input">
                        <option value="">اختر الحساب</option>
                        <option v-for="account in companyAccounts" :key="account.id" :value="account.id">
                            {{ account.name }} - {{ account.account_type_label }} - {{ account.currency }}
                            {{ account.account_suffix ? `- ****${account.account_suffix}` : '' }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.company_account_id" />
                </div>

                <div>
                    <InputLabel for="payment_method" value="طريقة الدفع" class="app-label" />
                    <select id="payment_method" v-model="form.payment_method" class="app-input">
                        <option value="">اختر الطريقة</option>
                        <option v-for="method in paymentMethods" :key="method.value" :value="method.value">{{ method.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.payment_method" />
                </div>

                <div>
                    <InputLabel for="reference_number" value="مرجع التحويل" class="app-label" />
                    <input id="reference_number" v-model="form.reference_number" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.reference_number" />
                </div>

                <div class="md:col-span-2">
                    <InputLabel for="received_by" value="اسم المستلم أو الموظف" class="app-label" />
                    <input id="received_by" v-model="form.received_by" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.received_by" />
                </div>
            </div>

            <div v-if="selectedCompanyAccount" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-600">بيانات الحساب المستلم</p>
                        <p class="mt-2 text-lg font-black text-slate-900">{{ selectedCompanyAccount.name }}</p>
                        <p class="mt-2 text-sm text-slate-600">
                            {{ selectedCompanyAccount.account_type_label }} - {{ selectedCompanyAccount.currency_label }} - {{ selectedCompanyAccount.beneficiary_name }}
                        </p>
                    </div>
                    <div class="text-sm text-slate-600">
                        <p v-if="selectedCompanyAccount.bank_name">الجهة: {{ selectedCompanyAccount.bank_name }}</p>
                        <p v-if="selectedCompanyAccount.account_number" dir="ltr">رقم الحساب: {{ selectedCompanyAccount.account_number }}</p>
                        <p v-if="selectedCompanyAccount.iban" dir="ltr">IBAN: {{ selectedCompanyAccount.iban }}</p>
                    </div>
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
