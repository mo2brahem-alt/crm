<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ProjectStudyFileForm from '@/Pages/Projects/Partials/ProjectStudyFileForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    project: Object,
    studyFile: Object,
    visibilityTypes: Array,
});

const form = useForm({
    title: props.studyFile.title ?? '',
    description: props.studyFile.description ?? '',
    file: null,
    visibility_type: props.studyFile.visibility_type ?? 'internal',
    is_client_viewable: props.studyFile.is_client_viewable ?? false,
    sort_order: props.studyFile.sort_order ?? 0,
});

const handleFileChange = (event) => {
    form.file = event.target.files?.[0] ?? null;
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('project-study-files.update', props.studyFile.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="`تعديل ${studyFile.title}`" />

    <div class="space-y-8">
        <PageHeader eyebrow="ملفات دراسة المشروع" :title="`تعديل ${studyFile.title}`" :description="`المشروع: ${project.name} • يمكنك تحديث البيانات أو استبدال الملف مع الحفاظ على نفس قيود الحجم والصيغ.`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة للمشروع</Link>
            </template>
        </PageHeader>

        <ProjectStudyFileForm
            :form="form"
            :project="project"
            :visibility-types="visibilityTypes"
            :current-study-file="studyFile"
            submit-label="حفظ التعديلات"
            @submit="submit"
            @file-change="handleFileChange"
        />
    </div>
</template>
