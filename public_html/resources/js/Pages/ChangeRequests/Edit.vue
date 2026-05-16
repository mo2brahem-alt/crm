<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ChangeRequestForm from '@/Pages/ChangeRequests/Partials/ChangeRequestForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    changeRequest: Object,
    projects: Array,
    requestTypes: Array,
    requestedByOptions: Array,
    executionContexts: Array,
    changeRequestStatuses: Array,
});

const form = useForm({
    id: props.changeRequest.id,
    project_id: props.changeRequest.project_id,
    cr_number: props.changeRequest.cr_number ?? '',
    title: props.changeRequest.title ?? '',
    description: props.changeRequest.description ?? '',
    request_type: props.changeRequest.request_type ?? '',
    requested_by: props.changeRequest.requested_by ?? '',
    request_date: props.changeRequest.request_date ?? '',
    execution_context: props.changeRequest.execution_context ?? '',
    cost: props.changeRequest.cost ?? 0,
    selling_price: props.changeRequest.selling_price ?? 0,
    estimated_delivery_date: props.changeRequest.estimated_delivery_date ?? '',
    actual_delivery_date: props.changeRequest.actual_delivery_date ?? '',
    status: props.changeRequest.status ?? '',
    progress_percentage: props.changeRequest.progress_percentage ?? 0,
    notes: props.changeRequest.notes ?? '',
    reopen_project: false,
    attachments: [],
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('change-requests.update', props.changeRequest.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="`تعديل ${changeRequest.cr_number}`" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="طلبات التغيير"
            :title="changeRequest.title"
            description="حدّث حالة طلب التغيير ونسبة إنجازه وبياناته المالية مع الحفاظ على ارتباطه بالمشروع الأصلي."
        >
            <template #actions>
                <Link :href="route('change-requests.show', changeRequest.id)" class="app-button-secondary">عرض الطلب</Link>
            </template>
        </PageHeader>

        <ChangeRequestForm
            :form="form"
            :projects="projects"
            :request-types="requestTypes"
            :requested-by-options="requestedByOptions"
            :execution-contexts="executionContexts"
            :change-request-statuses="changeRequestStatuses"
            :existing-attachments="changeRequest.attachments"
            mode="internal"
            :submit-label="'حفظ التعديلات'"
            :cancel-url="route('change-requests.show', changeRequest.id)"
            @submit="submit"
        />
    </div>
</template>
