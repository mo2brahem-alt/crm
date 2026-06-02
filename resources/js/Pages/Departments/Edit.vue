<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { route } from '@/lib/route';
import DepartmentForm from '@/Pages/Departments/Partials/DepartmentForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    department: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.department.name,
    code: props.department.code,
    manager_name: props.department.manager_name ?? '',
    notes: props.department.notes ?? '',
    is_active: props.department.is_active,
});

const submit = () => {
    form.put(route('departments.update', props.department.id));
};
</script>

<template>
    <Head :title="`Edit ${department.name}`" />

    <div class="space-y-8">
        <PageHeader
            :title="`Edit ${department.name}`"
            description="Update the department details while preserving the same validation and UI pattern used across the module."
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
            submit-label="Save Changes"
            @submit="submit"
        />
    </div>
</template>
