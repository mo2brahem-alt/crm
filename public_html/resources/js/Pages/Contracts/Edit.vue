<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ContractForm from '@/Pages/Contracts/Partials/ContractForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    contract: Object,
    clients: Array,
    quotations: Array,
    contractStatuses: Array,
    contractPaymentTypes: Array,
    contractPaymentScheduleStatuses: Array,
    projectCurrencies: Array,
});

const form = useForm({
    client_id: props.contract.client_id ?? '',
    quotation_id: props.contract.quotation_id ?? '',
    contract_number: props.contract.contract_number ?? '',
    title: props.contract.title ?? '',
    description: props.contract.description ?? '',
    contract_date: props.contract.contract_date ?? '',
    start_date: props.contract.start_date ?? '',
    expected_end_date: props.contract.expected_end_date ?? '',
    total_amount: props.contract.total_amount ?? 0,
    currency: props.contract.currency ?? 'EGP',
    status: props.contract.status ?? 'draft',
    notes: props.contract.notes ?? '',
    terms: props.contract.terms ?? '',
    payment_terms: props.contract.payment_terms ?? '',
    payment_schedules: props.contract.payment_schedules?.length ? props.contract.payment_schedules : [],
});

const submit = () => {
    form.put(route('contracts.update', props.contract.id));
};
</script>

<template>
    <Head :title="contract.contract_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="العقود" :title="contract.contract_number" description="حدّث بيانات العقد ودفعاته مع الحفاظ على دورة العمل الحالية.">
            <template #actions>
                <Link :href="route('contracts.show', contract.id)" class="app-button-secondary">عرض العقد</Link>
            </template>
        </PageHeader>

        <ContractForm
            :form="form"
            :clients="clients"
            :quotations="quotations"
            :contract-statuses="contractStatuses"
            :contract-payment-types="contractPaymentTypes"
            :contract-payment-schedule-statuses="contractPaymentScheduleStatuses"
            :project-currencies="projectCurrencies"
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
