<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ProjectPaymentForm from '@/Pages/Projects/Partials/ProjectPaymentForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    project: Object,
    payment: Object,
    stages: Array,
    claims: Array,
    paymentTypes: Array,
    paymentStatuses: Array,
});

const form = useForm({
    project_stage_id: props.payment.project_stage_id ?? '',
    claim_id: props.payment.claim_id ?? '',
    title: props.payment.title ?? '',
    payment_type: props.payment.payment_type ?? '',
    amount: props.payment.amount ?? 0,
    percentage: props.payment.percentage ?? '',
    due_date: props.payment.due_date ?? '',
    paid_date: props.payment.paid_date ?? '',
    paid_amount: props.payment.paid_amount ?? 0,
    status: props.payment.status ?? 'not_due',
    notes: props.payment.notes ?? '',
});

const submit = () => {
    form.put(route('project-payments.update', props.payment.id));
};
</script>

<template>
    <Head :title="`تعديل ${payment.title}`" />

    <div class="space-y-8">
        <PageHeader eyebrow="الدفعات" :title="`تعديل ${payment.title}`" :description="`المشروع: ${project.name}`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة إلى المشروع</Link>
            </template>
        </PageHeader>

        <ProjectPaymentForm
            :form="form"
            :project="project"
            :stages="stages"
            :claims="claims"
            :payment-types="paymentTypes"
            :payment-statuses="paymentStatuses"
            :receipts-count="payment.receipts_count"
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
