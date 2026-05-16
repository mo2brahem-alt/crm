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
    account: Object,
    accountTypes: Array,
    accountStatuses: Array,
    currencies: Array,
});

const form = useForm({
    name: props.account.name ?? '',
    account_type: props.account.account_type ?? '',
    account_number: props.account.account_number ?? '',
    iban: props.account.iban ?? '',
    beneficiary_name: props.account.beneficiary_name ?? '',
    bank_name: props.account.bank_name ?? '',
    currency: props.account.currency ?? 'EGP',
    opening_balance: props.account.opening_balance ?? 0,
    status: props.account.status ?? 'active',
    notes: props.account.notes ?? '',
});

const submit = () => {
    form.put(route('company-accounts.update', props.account.id));
};
</script>

<template>
    <Head :title="`تعديل ${account.name}`" />

    <div class="space-y-8">
        <PageHeader eyebrow="حسابات الشركة" :title="`تعديل ${account.name}`" description="حدّث بيانات الحساب مع الحفاظ على كشف الحركة والرصد المحاسبي الآلي.">
            <template #actions>
                <Link :href="route('company-accounts.show', account.id)" class="app-button-secondary">عرض الحساب</Link>
            </template>
        </PageHeader>

        <CompanyAccountForm
            :form="form"
            :account-types="accountTypes"
            :account-statuses="accountStatuses"
            :currencies="currencies"
            submit-label="حفظ التعديلات"
            @submit="submit"
        />
    </div>
</template>
