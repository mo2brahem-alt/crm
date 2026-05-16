<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import InvoiceForm from '@/Pages/Invoices/Partials/InvoiceForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    clients: Array,
    claims: Array,
    quotations: Array,
    contracts: Array,
    contractPaymentSchedules: Array,
    projects: Array,
    changeRequests: Array,
    companyAccounts: Array,
    invoiceStatuses: Array,
    defaults: Object,
});

const form = useForm({
    client_id: props.defaults.client_id ?? '',
    claim_id: props.defaults.claim_id ?? '',
    quotation_id: props.defaults.quotation_id ?? '',
    contract_id: props.defaults.contract_id ?? '',
    contract_payment_schedule_id: props.defaults.contract_payment_schedule_id ?? '',
    company_account_id: props.defaults.company_account_id ?? '',
    project_id: props.defaults.project_id ?? '',
    change_request_id: props.defaults.change_request_id ?? '',
    parent_invoice_id: props.defaults.parent_invoice_id ?? '',
    invoice_number: props.defaults.invoice_number ?? '',
    title: props.defaults.title ?? '',
    issue_date: props.defaults.issue_date ?? '',
    due_date: props.defaults.due_date ?? '',
    discount: props.defaults.discount ?? 0,
    tax: props.defaults.tax ?? 0,
    paid_amount: 0,
    status: props.defaults.status ?? 'draft',
    notes: '',
    items: props.defaults.items?.length ? props.defaults.items : [{ item_name: '', description: '', quantity: 1, unit_price: 0 }],
});

const submit = () => {
    form.post(route('invoices.store'));
};
</script>

<template>
    <Head title="إضافة فاتورة" />

    <div class="space-y-8">
        <PageHeader eyebrow="الفواتير" title="إضافة فاتورة جديدة" description="يمكن ربط الفاتورة بالعقد ودفعة العقد أو بالمشروع أو بطلب التغيير حسب المستند الأصلي.">
            <template #actions>
                <Link :href="route('invoices.index')" class="app-button-secondary">العودة إلى الفواتير</Link>
            </template>
        </PageHeader>

        <InvoiceForm
            :form="form"
            :clients="clients"
            :claims="claims"
            :quotations="quotations"
            :contracts="contracts"
            :contract-payment-schedules="contractPaymentSchedules"
            :projects="projects"
            :change-requests="changeRequests"
            :company-accounts="companyAccounts"
            :invoice-statuses="invoiceStatuses"
            submit-label="حفظ الفاتورة"
            @submit="submit"
        />
    </div>
</template>
