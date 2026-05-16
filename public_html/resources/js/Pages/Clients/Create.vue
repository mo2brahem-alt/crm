<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ClientForm from '@/Pages/Clients/Partials/ClientForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const form = useForm({
    name: '',
    company_name: '',
    logo: null,
    phone: '',
    email: '',
    address: '',
    contact_person: '',
    notes: '',
    portal_name: '',
    portal_email: '',
    portal_password: '',
});

const submit = () => {
    form.post(route('clients.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="إضافة عميل" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="العملاء"
            title="إضافة عميل جديد"
            description="أنشئ ملف عميل جديد ليكون نقطة البداية لربط المشاريع والمستندات والدفعات مستقبلًا."
        >
            <template #actions>
                <Link
                    :href="route('clients.index')"
                    class="app-button-secondary"
                >
                    العودة إلى العملاء
                </Link>
            </template>
        </PageHeader>

        <ClientForm
            :form="form"
            submit-label="حفظ العميل"
            @submit="submit"
        />
    </div>
</template>
