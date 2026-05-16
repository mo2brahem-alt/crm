<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ChangeRequestForm from '@/Pages/ChangeRequests/Partials/ChangeRequestForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    projects: Array,
    requestTypes: Array,
    requestedByOptions: Array,
    executionContexts: Array,
    changeRequestStatuses: Array,
    defaults: Object,
    formMode: {
        type: String,
        default: 'internal',
    },
    selectedProject: {
        type: Object,
        default: null,
    },
    backUrl: {
        type: String,
        default: '',
    },
});

const isPortalMode = computed(() => props.formMode === 'client');

const form = useForm({
    project_id: props.defaults.project_id ?? '',
    cr_number: props.defaults.cr_number ?? '',
    title: '',
    description: '',
    request_type: props.defaults.request_type ?? 'modification',
    requested_by: props.defaults.requested_by ?? 'client',
    request_date: props.defaults.request_date ?? '',
    execution_context: props.defaults.execution_context ?? 'during_execution',
    cost: 0,
    selling_price: 0,
    estimated_delivery_date: '',
    actual_delivery_date: '',
    status: props.defaults.status ?? 'new',
    progress_percentage: props.defaults.progress_percentage ?? 0,
    notes: '',
    reopen_project: false,
    attachments: [],
});

const submit = () => {
    form.post(route('change-requests.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="isPortalMode ? 'إرسال مهمة / طلب تعديل' : 'إضافة طلب تغيير'" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="طلبات التغيير"
            :title="isPortalMode ? 'إرسال مهمة جديدة للمشروع' : 'إضافة طلب تغيير جديد'"
            :description="isPortalMode
                ? 'أرسل المهمة أو التعديل المطلوب على مشروعك، وسيتم تحويله إلى طلب تعديل (CR) ومراجعته من الإدارة ثم متابعة نسبة إنجازه من داخل البوابة.'
                : 'سجّل طلب التغيير على المشروع وحدد حالته وتكلفته وسعره ونسبة إنجازه الحالية.'"
        >
            <template #actions>
                <Link :href="backUrl || route('change-requests.index')" class="app-button-secondary">
                    {{ isPortalMode ? 'العودة إلى المشروع' : 'العودة إلى الطلبات' }}
                </Link>
            </template>
        </PageHeader>

        <ChangeRequestForm
            :form="form"
            :projects="projects"
            :request-types="requestTypes"
            :requested-by-options="requestedByOptions"
            :execution-contexts="executionContexts"
            :change-request-statuses="changeRequestStatuses"
            :mode="formMode"
            :selected-project="selectedProject"
            :cancel-url="backUrl"
            :submit-label="isPortalMode ? 'إرسال المهمة للإدارة' : 'حفظ طلب التغيير'"
            @submit="submit"
        />
    </div>
</template>
