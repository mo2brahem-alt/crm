<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ProjectStageForm from '@/Pages/Projects/Partials/ProjectStageForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    project: Object,
    defaults: Object,
    stageStatuses: Array,
});

const form = useForm({
    name: '',
    description: '',
    start_date: '',
    expected_end_date: '',
    actual_completion_date: '',
    status: props.defaults.status ?? 'not_started',
    progress_percentage: props.defaults.progress_percentage ?? 0,
    sort_order: props.defaults.sort_order ?? 1,
    notes: '',
});

const submit = () => {
    form.post(route('projects.stages.store', props.project.id));
};
</script>

<template>
    <Head title="إضافة مرحلة" />

    <div class="space-y-8">
        <PageHeader eyebrow="مراحل المشروع" title="إضافة مرحلة جديدة" :description="`المشروع: ${project.name}`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة للمشروع</Link>
            </template>
        </PageHeader>

        <ProjectStageForm
            :form="form"
            :project="project"
            :stage-statuses="stageStatuses"
            submit-label="حفظ المرحلة"
            @submit="submit"
        />
    </div>
</template>
