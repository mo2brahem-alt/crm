<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ClaimForm from '@/Pages/Claims/Partials/ClaimForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    clients: Array,
    quotations: Array,
    contracts: Array,
    contractPaymentSchedules: Array,
    companyAccounts: Array,
    projects: Array,
    changeRequests: Array,
    claimStatuses: Array,
    defaults: Object,
});

const form = useForm({
    client_id: props.defaults.client_id ?? '',
    quotation_id: props.defaults.quotation_id ?? '',
    contract_id: props.defaults.contract_id ?? '',
    contract_payment_schedule_id: props.defaults.contract_payment_schedule_id ?? '',
    company_account_id: props.defaults.company_account_id ?? '',
    project_id: props.defaults.project_id ?? '',
    change_request_id: props.defaults.change_request_id ?? '',
    parent_claim_id: props.defaults.parent_claim_id ?? '',
    claim_number: props.defaults.claim_number ?? '',
    title: props.defaults.title ?? '',
    issue_date: props.defaults.issue_date ?? '',
    due_date: props.defaults.due_date ?? '',
    discount: 0,
    tax: 0,
    status: props.defaults.status ?? 'draft',
    notes: '',
    items: [{ item_name: '', description: '', quantity: 1, unit_price: 0 }],
});

const submit = () => {
    form.post(route('claims.store'));
};
</script>

<template>
    <Head title="إضافة مطالبة" />

    <div class="space-y-8">
        <PageHeader eyebrow="المطالبات" title="إضافة مطالبة جديدة" description="يمكن ربط المطالبة بالعقد ودفعة العقد أو بالمشروع أو بطلب التغيير حسب السياق الحالي.">
            <template #actions>
                <Link :href="route('claims.index')" class="app-button-secondary">العودة إلى المطالبات</Link>
            </template>
        </PageHeader>

        <ClaimForm
            :form="form"
            :clients="clients"
            :quotations="quotations"
            :contracts="contracts"
            :contract-payment-schedules="contractPaymentSchedules"
            :company-accounts="companyAccounts"
            :projects="projects"
            :change-requests="changeRequests"
            :claim-statuses="claimStatuses"
            submit-label="حفظ المطالبة"
            @submit="submit"
        />
    </div>
</template>
