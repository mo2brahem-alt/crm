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
    attachment: Object,
    attachmentCategories: Array,
});

const form = useForm({
    title: props.attachment.title ?? '',
    file: null,
    category: props.attachment.category ?? '',
    notes: props.attachment.notes ?? '',
});

const handleFileChange = (event) => {
    form.file = event.target.files?.[0] ?? null;
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('project-attachments.update', props.attachment.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="`تعديل ${attachment.title}`" />

    <div class="space-y-8">
        <PageHeader eyebrow="مرفقات المشروع" :title="`تعديل ${attachment.title}`" :description="`المشروع: ${project.name} • يمكنك تعديل البيانات أو استبدال الملف مع الالتزام بنفس الصيغ والحجم.`">
            <template #actions>
                <Link :href="route('projects.show', project.id)" class="app-button-secondary">العودة للمشروع</Link>
            </template>
        </PageHeader>

        <ProjectAttachmentForm
            :form="form"
            :project="project"
            :attachment-categories="attachmentCategories"
            :current-attachment="attachment"
            submit-label="حفظ التعديلات"
            @submit="submit"
            @file-change="handleFileChange"
        />
    </div>
</template>
