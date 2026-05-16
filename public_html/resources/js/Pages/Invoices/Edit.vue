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
    invoice: Object,
    clients: Array,
    claims: Array,
    quotations: Array,
    contracts: Array,
    contractPaymentSchedules: Array,
    projects: Array,
    changeRequests: Array,
    companyAccounts: Array,
    invoiceStatuses: Array,
});

const form = useForm({
    client_id: props.invoice.client_id ?? '',
    claim_id: props.invoice.claim_id ?? '',
    quotation_id: props.invoice.quotation_id ?? '',
    contract_id: props.invoice.contract_id ?? '',
    contract_payment_schedule_id: props.invoice.contract_payment_schedule_id ?? '',
    company_account_id: props.invoice.company_account_id ?? '',
    project_id: props.invoice.project_id ?? '',
    change_request_id: props.invoice.change_request_id ?? '',
    parent_invoice_id: props.invoice.parent_invoice_id ?? '',
    invoice_number: props.invoice.invoice_number ?? '',
    title: props.invoice.title ?? '',
    issue_date: props.invoice.issue_date ?? '',
    due_date: props.invoice.due_date ?? '',
    discount: props.invoice.discount ?? 0,
    tax: props.invoice.tax ?? 0,
    paid_amount: props.invoice.paid_amount ?? 0,
    status: props.invoice.status ?? 'draft',
    notes: props.invoice.notes ?? '',
    items: props.invoice.items?.length ? props.invoice.items : [{ item_name: '', description: '', quantity: 1, unit_price: 0 }],
});

const submit = () => {
    form.put(route('invoices.update', props.invoice.id));
};
</script>

<template>
    <Head :title="invoice.invoice_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="الفواتير" :title="invoice.invoice_number" description="حدّث الفاتورة مع الحفاظ على علاقتها بالعقد أو المشروع أو طلب التغيير.">
            <template #actions>
                <Link :href="route('invoices.show', invoice.id)" class="app-button-secondary">عرض الفاتورة</Link>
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
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
