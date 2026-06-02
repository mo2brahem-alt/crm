<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import QuotationForm from '@/Pages/Quotations/Partials/QuotationForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    clients: Array,
    projects: Array,
    changeRequests: Array,
    quotationStatuses: Array,
    projectCurrencies: Array,
    defaults: Object,
});

const form = useForm({
    client_id: props.defaults.client_id ?? '',
    project_id: props.defaults.project_id ?? '',
    change_request_id: props.defaults.change_request_id ?? '',
    parent_quotation_id: props.defaults.parent_quotation_id ?? '',
    quotation_number: props.defaults.quotation_number ?? '',
    title: props.defaults.title ?? '',
    description: props.defaults.description ?? '',
    issue_date: props.defaults.issue_date ?? '',
    valid_until: props.defaults.valid_until ?? '',
    currency: props.defaults.currency ?? 'EGP',
    discount: 0,
    tax: 0,
    status: props.defaults.status ?? 'draft',
    notes: '',
    terms: '',
    execution_period: '',
    payment_terms: '',
    items: [{ item_name: '', description: '', quantity: 1, unit_price: 0 }],
});

const submit = () => {
    form.post(route('quotations.store'));
};
</script>

<template>
    <Head title="إضافة عرض سعر" />

    <div class="space-y-8">
        <PageHeader eyebrow="عروض الأسعار" title="إضافة عرض سعر جديد" description="هذه هي بداية دورة العمل: عرض السعر يسبق العقد، ولا يمكن إنشاء عقد إلا بعد قبول هذا العرض.">
            <template #actions>
                <Link :href="route('quotations.index')" class="app-button-secondary">العودة إلى العروض</Link>
            </template>
        </PageHeader>

        <QuotationForm
            :form="form"
            :clients="clients"
            :projects="projects"
            :change-requests="changeRequests"
            :quotation-statuses="quotationStatuses"
            :project-currencies="projectCurrencies"
            submit-label="حفظ عرض السعر"
            @submit="submit"
        />
    </div>
</template>
