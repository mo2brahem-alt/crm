<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ClientForm from '@/Pages/Clients/Partials/ClientForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    client: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.client.name ?? '',
    company_name: props.client.company_name ?? '',
    logo: null,
    phone: props.client.phone ?? '',
    email: props.client.email ?? '',
    address: props.client.address ?? '',
    contact_person: props.client.contact_person ?? '',
    notes: props.client.notes ?? '',
    portal_name: props.client.portal_name ?? '',
    portal_email: props.client.portal_email ?? '',
    portal_password: '',
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'put',
    })).post(route('clients.update', props.client.id), {
        forceFormData: true,
    });
};
</script>

<template>
    <Head :title="`تعديل ${client.name}`" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="العملاء"
            :title="`تعديل ${client.name}`"
            description="يمكنك تحديث بيانات العميل الحالية مع الحفاظ على الروابط المستقبلية مع المشاريع والمستندات."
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
            :current-logo-url="client.logo_url"
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
