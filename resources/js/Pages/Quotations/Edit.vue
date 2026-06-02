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
    quotation: Object,
    clients: Array,
    projects: Array,
    changeRequests: Array,
    quotationStatuses: Array,
    projectCurrencies: Array,
});

const form = useForm({
    client_id: props.quotation.client_id ?? '',
    project_id: props.quotation.project_id ?? '',
    change_request_id: props.quotation.change_request_id ?? '',
    parent_quotation_id: props.quotation.parent_quotation_id ?? '',
    quotation_number: props.quotation.quotation_number ?? '',
    title: props.quotation.title ?? '',
    description: props.quotation.description ?? '',
    issue_date: props.quotation.issue_date ?? '',
    valid_until: props.quotation.valid_until ?? '',
    currency: props.quotation.currency ?? 'EGP',
    discount: props.quotation.discount ?? 0,
    tax: props.quotation.tax ?? 0,
    status: props.quotation.status ?? 'draft',
    notes: props.quotation.notes ?? '',
    terms: props.quotation.terms ?? '',
    execution_period: props.quotation.execution_period ?? '',
    payment_terms: props.quotation.payment_terms ?? '',
    items: props.quotation.items?.length ? props.quotation.items : [{ item_name: '', description: '', quantity: 1, unit_price: 0 }],
});

const submit = () => {
    form.put(route('quotations.update', props.quotation.id));
};
</script>

<template>
    <Head :title="quotation.quotation_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="عروض الأسعار" :title="quotation.quotation_number" description="حدّث عرض السعر مع الحفاظ على علاقته بالمشروع أو طلب التغيير أو العقود المشتقة منه.">
            <template #actions>
                <Link :href="route('quotations.show', quotation.id)" class="app-button-secondary">عرض عرض السعر</Link>
            </template>
        </PageHeader>

        <QuotationForm
            :form="form"
            :clients="clients"
            :projects="projects"
            :change-requests="changeRequests"
            :quotation-statuses="quotationStatuses"
            :project-currencies="projectCurrencies"
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
