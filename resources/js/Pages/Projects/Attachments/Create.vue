<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ProjectAttachmentForm from '@/Pages/Projects/Partials/ProjectAttachmentForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    project: Object,
    attachmentCategories: Array,
});

const form = useForm({
    title: '',
    file: null,
    category: '',
    notes: '',
});

const handleFileChange = (event) => {
    form.file = event.target.files?.[0] ?? null;
};

const submit = () => {
    form.post(route('projects.attachments.store', props.project.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="رفع مرفق" />

    <div class="space-y-8">
        <PageHeader eyebrow="مرفقات المشروع" title="رفع مرفق جديد" :description="`المشروع: ${project.name} • الحد الأقصى 15 MB • حدّد التصنيف الصحيح قبل الحفظ.`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة للمشروع</Link>
            </template>
        </PageHeader>

        <ProjectAttachmentForm
            :form="form"
            :project="project"
            :attachment-categories="attachmentCategories"
            submit-label="رفع المرفق"
            @submit="submit"
            @file-change="handleFileChange"
        />
    </div>
</template>
