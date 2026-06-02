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
    stages: Array,
    claims: Array,
    paymentTypes: Array,
    paymentStatuses: Array,
    defaults: Object,
});

const form = useForm({
    project_stage_id: '',
    claim_id: props.defaults.claim_id ?? '',
    title: '',
    payment_type: '',
    amount: 0,
    percentage: '',
    due_date: '',
    paid_date: '',
    paid_amount: props.defaults.paid_amount ?? 0,
    status: props.defaults.status ?? 'not_due',
    notes: '',
});

const submit = () => {
    form.post(route('projects.payments.store', props.project.id));
};
</script>

<template>
    <Head title="إضافة دفعة" />

    <div class="space-y-8">
        <PageHeader eyebrow="الدفعات" title="إضافة دفعة جديدة" :description="`المشروع: ${project.name}`">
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
            submit-label="حفظ الدفعة"
            @submit="submit"
        />
    </div>
</template>
