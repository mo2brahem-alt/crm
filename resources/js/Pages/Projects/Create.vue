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
    clients: Array,
    projectTypes: Array,
    projectStatuses: Array,
    projectCurrencies: Array,
});

const form = useForm({
    client_id: '',
    name: '',
    type: '',
    currency: 'EGP',
    description: '',
    logo: null,
    price: 0,
    cost: 0,
    start_date: '',
    expected_delivery_date: '',
    actual_delivery_date: '',
    status: 'draft',
    notes: '',
});

const submit = () => {
    form.post(route('projects.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="إضافة مشروع" />

    <div class="space-y-8">
        <PageHeader eyebrow="المشاريع" title="إضافة مشروع جديد" description="أنشئ مشروعًا جديدًا واربطه بالعميل المناسب مع ضبط العملة والتواريخ والتكلفة والسعر منذ البداية." >
            <template #actions>
                <Link :href="route('projects.index')" class="app-button-secondary">العودة إلى المشاريع</Link>
            </template>
        </PageHeader>

        <ProjectForm
            :form="form"
            :clients="clients"
            :project-types="projectTypes"
            :project-statuses="projectStatuses"
            :project-currencies="projectCurrencies"
            submit-label="حفظ المشروع"
            @submit="submit"
        />
    </div>
</template>
