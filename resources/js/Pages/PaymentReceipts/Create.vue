<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import PaymentReceiptForm from '@/Pages/PaymentReceipts/Partials/PaymentReceiptForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    project: Object,
    payment: Object,
    claim: Object,
    invoice: Object,
    companyAccounts: Array,
    paymentMethods: Array,
    defaults: Object,
});

const form = useForm({
    receipt_number: props.defaults.receipt_number ?? '',
    receipt_date: props.defaults.receipt_date ?? '',
    amount_received: '',
    company_account_id: props.defaults.company_account_id ?? '',
    payment_method: '',
    reference_number: '',
    received_by: '',
    notes: '',
});

const submit = () => {
    form.post(route('project-payments.receipts.store', props.payment.id));
};
</script>

<template>
    <Head title="إضافة إيصال" />

    <div class="space-y-8">
        <PageHeader eyebrow="إيصالات الاستلام" title="إنشاء إيصال جديد" :description="`الدفعة: ${payment.title}`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة إلى المشروع</Link>
            </template>
        </PageHeader>

        <PaymentReceiptForm
            :form="form"
            :project="project"
            :payment="payment"
            :claim="claim"
            :invoice="invoice"
            :company-accounts="companyAccounts"
            :payment-methods="paymentMethods"
            submit-label="حفظ الإيصال"
            @submit="submit"
        />
    </div>
</template>
