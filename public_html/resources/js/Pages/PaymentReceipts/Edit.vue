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
    receipt: Object,
    companyAccounts: Array,
    paymentMethods: Array,
});

const form = useForm({
    receipt_number: props.receipt.receipt_number ?? '',
    receipt_date: props.receipt.receipt_date ?? '',
    amount_received: props.receipt.amount_received ?? '',
    company_account_id: props.receipt.company_account_id ?? '',
    payment_method: props.receipt.payment_method ?? '',
    reference_number: props.receipt.reference_number ?? '',
    received_by: props.receipt.received_by ?? '',
    notes: props.receipt.notes ?? '',
});

const submit = () => {
    form.put(route('payment-receipts.update', props.receipt.id));
};
</script>

<template>
    <Head :title="`تعديل ${receipt.receipt_number}`" />

    <div class="space-y-8">
        <PageHeader eyebrow="إيصالات الاستلام" :title="`تعديل ${receipt.receipt_number}`" :description="`الدفعة: ${payment.title}`">
            <template #actions>
                <Link :href="route('payment-receipts.show', receipt.id)" class="app-button-secondary">عرض الإيصال</Link>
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
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
