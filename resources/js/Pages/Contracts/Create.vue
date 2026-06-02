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
    clients: Array,
    quotations: Array,
    contractStatuses: Array,
    contractPaymentTypes: Array,
    contractPaymentScheduleStatuses: Array,
    projectCurrencies: Array,
    defaults: Object,
});

const form = useForm({
    client_id: props.defaults.client_id ?? '',
    quotation_id: props.defaults.quotation_id ?? '',
    contract_number: props.defaults.contract_number ?? '',
    title: props.defaults.title ?? '',
    description: props.defaults.description ?? '',
    contract_date: props.defaults.contract_date ?? '',
    start_date: props.defaults.start_date ?? '',
    expected_end_date: props.defaults.expected_end_date ?? '',
    total_amount: props.defaults.total_amount ?? 0,
    currency: props.defaults.currency ?? 'EGP',
    status: props.defaults.status ?? 'draft',
    notes: props.defaults.notes ?? '',
    terms: props.defaults.terms ?? '',
    payment_terms: props.defaults.payment_terms ?? '',
    payment_schedules: props.defaults.payment_schedules?.length ? props.defaults.payment_schedules : [],
});

const submit = () => {
    form.post(route('contracts.store'));
};
</script>

<template>
    <Head title="إضافة عقد" />

    <div class="space-y-8">
        <PageHeader eyebrow="العقود" title="إضافة عقد جديد" description="أنشئ عقدًا مبنيًا على عرض سعر مقبول، ثم عرّف دفعاته ليتم توليد المطالبات والفواتير تلقائيًا عند الاعتماد.">
            <template #actions>
                <Link :href="route('contracts.index')" class="app-button-secondary">العودة إلى العقود</Link>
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
            submit-label="حفظ العقد"
            @submit="submit"
        />
    </div>
</template>
