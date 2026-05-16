<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import AppShell from '@/Layouts/AppShell.vue';
import CompanyAccountForm from '@/Pages/CompanyAccounts/Partials/CompanyAccountForm.vue';
import { route } from '@/lib/route';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    accountTypes: Array,
    accountStatuses: Array,
    currencies: Array,
    defaults: Object,
});

const form = useForm({
    name: '',
    account_type: '',
    account_number: '',
    iban: '',
    beneficiary_name: '',
    bank_name: '',
    currency: props.defaults.currency ?? 'EGP',
    opening_balance: props.defaults.opening_balance ?? 0,
    status: props.defaults.status ?? 'active',
    notes: '',
});

const submit = () => {
    form.post(route('company-accounts.store'));
};
</script>

<template>
    <Head title="إضافة حساب شركة" />

    <div class="space-y-8">
        <PageHeader eyebrow="حسابات الشركة" title="إضافة حساب شركة جديد" description="أنشئ قناة تحصيل جديدة للشركة مثل بنك أو خزنة أو محفظة أو إنستا باي.">
            <template #actions>
                <Link :href="route('company-accounts.index')" class="app-button-secondary">العودة إلى الحسابات</Link>
            </template>
        </PageHeader>

        <CompanyAccountForm
            :form="form"
            :account-types="accountTypes"
            :account-statuses="accountStatuses"
            :currencies="currencies"
            submit-label="حفظ الحساب"
            @submit="submit"
        />
    </div>
</template>
