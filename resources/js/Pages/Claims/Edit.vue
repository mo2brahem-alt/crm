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
    claim: Object,
    clients: Array,
    quotations: Array,
    contracts: Array,
    contractPaymentSchedules: Array,
    companyAccounts: Array,
    projects: Array,
    changeRequests: Array,
    claimStatuses: Array,
});

const form = useForm({
    client_id: props.claim.client_id ?? '',
    quotation_id: props.claim.quotation_id ?? '',
    contract_id: props.claim.contract_id ?? '',
    contract_payment_schedule_id: props.claim.contract_payment_schedule_id ?? '',
    company_account_id: props.claim.company_account_id ?? '',
    project_id: props.claim.project_id ?? '',
    change_request_id: props.claim.change_request_id ?? '',
    parent_claim_id: props.claim.parent_claim_id ?? '',
    claim_number: props.claim.claim_number ?? '',
    title: props.claim.title ?? '',
    issue_date: props.claim.issue_date ?? '',
    due_date: props.claim.due_date ?? '',
    discount: props.claim.discount ?? 0,
    tax: props.claim.tax ?? 0,
    status: props.claim.status ?? 'draft',
    notes: props.claim.notes ?? '',
    items: props.claim.items?.length ? props.claim.items : [{ item_name: '', description: '', quantity: 1, unit_price: 0 }],
});

const submit = () => {
    form.put(route('claims.update', props.claim.id));
};
</script>

<template>
    <Head :title="claim.claim_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="المطالبات" :title="claim.claim_number" description="حدّث المطالبة مع الحفاظ على علاقتها بالعقد أو المشروع أو طلب التغيير.">
            <template #actions>
                <Link :href="route('claims.show', claim.id)" class="app-button-secondary">عرض المطالبة</Link>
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
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
