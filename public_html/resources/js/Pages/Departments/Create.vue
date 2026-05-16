<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { route } from '@/lib/route';
import DepartmentForm from '@/Pages/Departments/Partials/DepartmentForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const form = useForm({
    name: '',
    code: '',
    manager_name: '',
    notes: '',
    is_active: true,
});

const submit = () => {
    form.post(route('departments.store'));
};
</script>

<template>
    <Head title="Create Department" />

    <div class="space-y-8">
        <PageHeader
            title="Create Department"
            description="Add a new organizational unit to the ERP starter project with validation and clean persistence."
        >
            <template #actions>
                <Link
                    :href="route('departments.index')"
                    class="app-button-secondary"
                >
                    Back to Departments
                </Link>
            </template>
        </PageHeader>

        <DepartmentForm
            :form="form"
            submit-label="Create Department"
            @submit="submit"
        />
    </div>
</template>
