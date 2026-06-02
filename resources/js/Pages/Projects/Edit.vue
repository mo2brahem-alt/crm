<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ProjectForm from '@/Pages/Projects/Partials/ProjectForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    project: Object,
    clients: Array,
    projectTypes: Array,
    projectStatuses: Array,
    projectCurrencies: Array,
});

const form = useForm({
    client_id: props.project.client_id ?? '',
    name: props.project.name ?? '',
    type: props.project.type ?? '',
    currency: props.project.currency ?? 'EGP',
    description: props.project.description ?? '',
    logo: null,
    price: props.project.price ?? 0,
    cost: props.project.cost ?? 0,
    start_date: props.project.start_date ?? '',
    expected_delivery_date: props.project.expected_delivery_date ?? '',
    actual_delivery_date: props.project.actual_delivery_date ?? '',
    status: props.project.status ?? 'draft',
    notes: props.project.notes ?? '',
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('projects.update', props.project.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="`تعديل ${project.name}`" />

    <div class="space-y-8">
        <PageHeader eyebrow="المشاريع" :title="`تعديل ${project.name}`" description="حدّث بيانات المشروع الحالية مع الحفاظ على احتساب الربح ونسبة الربح تلقائيًا حسب العملة المختارة." >
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة إلى المشروع</Link>
            </template>
        </PageHeader>

        <ProjectForm
            :form="form"
            :clients="clients"
            :project-types="projectTypes"
            :project-statuses="projectStatuses"
            :project-currencies="projectCurrencies"
            :current-logo-url="project.logo_url"
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
