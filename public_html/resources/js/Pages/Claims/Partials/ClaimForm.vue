<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import LineItemsEditor from '@/Components/LineItemsEditor.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { formatCurrency } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps({
    form: { type: Object, required: true },
    clients: { type: Array, required: true },
    quotations: { type: Array, required: true },
    contracts: { type: Array, required: true },
    contractPaymentSchedules: { type: Array, required: true },
    companyAccounts: { type: Array, required: true },
    projects: { type: Array, required: true },
    changeRequests: { type: Array, required: true },
    claimStatuses: { type: Array, required: true },
    submitLabel: { type: String, default: 'حفظ المطالبة' },
});

defineEmits(['submit']);

const filteredQuotations = computed(() => {
    if (!props.form.client_id) {
        return props.quotations;
    }

    return props.quotations.filter((quotation) => Number(quotation.client_id) === Number(props.form.client_id));
});

const filteredContracts = computed(() => {
    return props.contracts.filter((contract) => {
        const matchesClient = !props.form.client_id || Number(contract.client_id) === Number(props.form.client_id);
        const matchesQuotation = !props.form.quotation_id || Number(contract.quotation_id) === Number(props.form.quotation_id);

        return matchesClient && matchesQuotation;
    });
});

const filteredSchedules = computed(() => {
    if (!props.form.contract_id) {
        return props.contractPaymentSchedules;
    }

    return props.contractPaymentSchedules.filter((schedule) => Number(schedule.contract_id) === Number(props.form.contract_id));
});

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

const documentCurrency = computed(() => {
    if (props.form.contract_id) {
        return props.contracts.find((item) => Number(item.id) === Number(props.form.contract_id))?.currency || 'EGP';
    }

    if (props.form.contract_payment_schedule_id) {
        const schedule = props.contractPaymentSchedules.find((item) => Number(item.id) === Number(props.form.contract_payment_schedule_id));
        const contract = props.contracts.find((item) => Number(item.id) === Number(schedule?.contract_id));

        return contract?.currency || 'EGP';
    }

    if (props.form.quotation_id) {
        return props.quotations.find((item) => Number(item.id) === Number(props.form.quotation_id))?.currency || 'EGP';
    }

    if (props.form.project_id) {
        return props.projects.find((item) => Number(item.id) === Number(props.form.project_id))?.currency || 'EGP';
    }

    if (props.form.change_request_id) {
        return props.changeRequests.find((item) => Number(item.id) === Number(props.form.change_request_id))?.currency || 'EGP';
    }

    return 'EGP';
});

const availableCompanyAccounts = computed(() => props.companyAccounts.filter((account) => {
    return account.currency === documentCurrency.value || Number(account.id) === Number(props.form.company_account_id);
}));

const selectedCompanyAccount = computed(() => props.companyAccounts.find((account) => Number(account.id) === Number(props.form.company_account_id)) || null);

watch(
    () => props.form.client_id,
    () => {
        const validQuotation = filteredQuotations.value.some((quotation) => Number(quotation.id) === Number(props.form.quotation_id));
        const validContract = filteredContracts.value.some((contract) => Number(contract.id) === Number(props.form.contract_id));
        const validProject = filteredProjects.value.some((project) => Number(project.id) === Number(props.form.project_id));

        if (!validQuotation) {
            props.form.quotation_id = '';
        }

        if (!validContract) {
            props.form.contract_id = '';
            props.form.contract_payment_schedule_id = '';
        }

        if (!validProject) {
            props.form.project_id = '';
            props.form.change_request_id = '';
        }
    },
);

watch(
    () => props.form.contract_id,
    (value) => {
        const contract = props.contracts.find((item) => Number(item.id) === Number(value));

        if (!contract) {
            props.form.contract_payment_schedule_id = '';
            return;
        }

        props.form.client_id = contract.client_id;
        props.form.quotation_id = contract.quotation_id || props.form.quotation_id;
        props.form.project_id = contract.project_id || props.form.project_id;

        const validSchedule = filteredSchedules.value.some((schedule) => Number(schedule.id) === Number(props.form.contract_payment_schedule_id));

        if (!validSchedule) {
            props.form.contract_payment_schedule_id = '';
        }
    },
);

watch(
    () => props.form.contract_payment_schedule_id,
    (value) => {
        const schedule = props.contractPaymentSchedules.find((item) => Number(item.id) === Number(value));

        if (!schedule) {
            return;
        }

        props.form.contract_id = schedule.contract_id;
        props.form.client_id = schedule.client_id;
        props.form.quotation_id = schedule.quotation_id || props.form.quotation_id;

        if (!props.form.title) {
            props.form.title = schedule.title;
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
    },
);

watch(
    documentCurrency,
    () => {
        if (
            props.form.company_account_id
            && !availableCompanyAccounts.value.some((account) => Number(account.id) === Number(props.form.company_account_id))
        ) {
            props.form.company_account_id = '';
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
                    <InputLabel for="quotation_id" value="عرض السعر" class="app-label" />
                    <select id="quotation_id" v-model="form.quotation_id" class="app-input">
                        <option value="">بدون عرض سعر</option>
                        <option v-for="quotation in filteredQuotations" :key="quotation.id" :value="quotation.id">
                            {{ quotation.quotation_number }} - {{ quotation.title }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.quotation_id" />
                </div>

                <div>
                    <InputLabel for="contract_id" value="العقد" class="app-label" />
                    <select id="contract_id" v-model="form.contract_id" class="app-input">
                        <option value="">بدون عقد</option>
                        <option v-for="contract in filteredContracts" :key="contract.id" :value="contract.id">
                            {{ contract.contract_number }} - {{ contract.title }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.contract_id" />
                </div>

                <div>
                    <InputLabel for="contract_payment_schedule_id" value="دفعة العقد" class="app-label" />
                    <select id="contract_payment_schedule_id" v-model="form.contract_payment_schedule_id" class="app-input">
                        <option value="">بدون دفعة محددة</option>
                        <option v-for="schedule in filteredSchedules" :key="schedule.id" :value="schedule.id">
                            {{ schedule.title }} - {{ Number(schedule.amount || 0).toFixed(2) }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.contract_payment_schedule_id" />
                </div>

                <div class="xl:col-span-2">
                    <InputLabel for="company_account_id" value="حساب الشركة للتحصيل" class="app-label" />
                    <select id="company_account_id" v-model="form.company_account_id" class="app-input">
                        <option value="">اختر الحساب المستهدف للتحصيل</option>
                        <option v-for="account in availableCompanyAccounts" :key="account.id" :value="account.id">
                            {{ account.name }} - {{ account.account_type_label }} - {{ account.currency }}
                            {{ account.account_suffix ? `- ****${account.account_suffix}` : '' }}
                        </option>
                    </select>
                    <p class="mt-2 text-xs text-slate-500">
                        سيظهر هذا الحساب داخل المطالبة والفاتورة المرتبطة، ولن يتغير الرصيد إلا عند تسجيل تحصيل فعلي مؤكد.
                    </p>
                    <InputError class="mt-2" :message="form.errors.company_account_id" />
                </div>

                <div>
                    <InputLabel for="project_id" value="المشروع" class="app-label" />
                    <select id="project_id" v-model="form.project_id" class="app-input">
                        <option value="">بدون مشروع</option>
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
                    <InputLabel for="claim_number" value="رقم المطالبة" class="app-label" />
                    <input id="claim_number" v-model="form.claim_number" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.claim_number" />
                </div>

                <div>
                    <InputLabel for="status" value="الحالة" class="app-label" />
                    <select id="status" v-model="form.status" class="app-input">
                        <option value="">اختر الحالة</option>
                        <option v-for="status in claimStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.status" />
                </div>

                <div class="xl:col-span-2">
                    <InputLabel for="title" value="عنوان المطالبة" class="app-label" />
                    <input id="title" v-model="form.title" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.title" />
                </div>

                <div>
                    <InputLabel for="issue_date" value="تاريخ الإصدار" class="app-label" />
                    <input id="issue_date" v-model="form.issue_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.issue_date" />
                </div>

                <div>
                    <InputLabel for="due_date" value="تاريخ الاستحقاق" class="app-label" />
                    <input id="due_date" v-model="form.due_date" type="date" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.due_date" />
                </div>
            </div>

            <div v-if="selectedCompanyAccount" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-600">بيانات حساب التحصيل المختار</p>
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
                <p v-if="selectedCompanyAccount.notes" class="mt-3 text-sm leading-6 text-slate-600">{{ selectedCompanyAccount.notes }}</p>
            </div>

            <div>
                <InputLabel for="notes" value="ملاحظات" class="app-label" />
                <textarea id="notes" v-model="form.notes" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.notes" />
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
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ formatCurrency(subtotal, documentCurrency) }}</p>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">الإجمالي</p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900" dir="ltr">{{ formatCurrency(total, documentCurrency) }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <PrimaryButton class="app-button border-0 shadow-none" :disabled="form.processing">
                    {{ submitLabel }}
                </PrimaryButton>
                <Link :href="route('claims.index')" class="app-button-secondary">إلغاء</Link>
            </div>
        </section>
    </form>
</template>
