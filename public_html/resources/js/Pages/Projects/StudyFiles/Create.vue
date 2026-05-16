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
    visibilityTypes: Array,
});

const form = useForm({
    title: '',
    description: '',
    file: null,
    visibility_type: 'internal',
    is_client_viewable: false,
    sort_order: 0,
});

const handleFileChange = (event) => {
    form.file = event.target.files?.[0] ?? null;
};

const submit = () => {
    form.post(route('projects.study-files.store', props.project.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="رفع ملف دراسة" />

    <div class="space-y-8">
        <PageHeader eyebrow="ملفات دراسة المشروع" title="رفع ملف دراسة جديد" :description="`المشروع: ${project.name} • الحد الأقصى 20 MB • معاينة العميل متاحة لملفات PDF والصور فقط.`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة للمشروع</Link>
            </template>
        </PageHeader>

        <ProjectStudyFileForm
            :form="form"
            :project="project"
            :visibility-types="visibilityTypes"
            submit-label="رفع ملف الدراسة"
            @submit="submit"
            @file-change="handleFileChange"
        />
    </div>
</template>
