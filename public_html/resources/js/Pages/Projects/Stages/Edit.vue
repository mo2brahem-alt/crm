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
    stage: Object,
    stageStatuses: Array,
});

const form = useForm({
    name: props.stage.name ?? '',
    description: props.stage.description ?? '',
    start_date: props.stage.start_date ?? '',
    expected_end_date: props.stage.expected_end_date ?? '',
    actual_completion_date: props.stage.actual_completion_date ?? '',
    status: props.stage.status ?? 'not_started',
    progress_percentage: props.stage.progress_percentage ?? 0,
    sort_order: props.stage.sort_order ?? 1,
    notes: props.stage.notes ?? '',
});

const submit = () => {
    form.put(route('project-stages.update', props.stage.id));
};
</script>

<template>
    <Head :title="`تعديل ${stage.name}`" />

    <div class="space-y-8">
        <PageHeader eyebrow="مراحل المشروع" :title="`تعديل ${stage.name}`" :description="`المشروع: ${project.name}`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة للمشروع</Link>
            </template>
        </PageHeader>

        <ProjectStageForm
            :form="form"
            :project="project"
            :stage-statuses="stageStatuses"
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
