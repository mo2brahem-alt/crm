<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';

defineProps({
    form: { type: Object, required: true },
    accountTypes: { type: Array, required: true },
    accountStatuses: { type: Array, required: true },
    currencies: { type: Array, required: true },
    submitLabel: { type: String, default: 'حفظ الحساب' },
});

defineEmits(['submit']);
</script>

<template>
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                <div class="xl:col-span-2">
                    <InputLabel for="name" value="اسم الحساب" class="app-label" />
                    <input id="name" v-model="form.name" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="account_type" value="نوع الحساب" class="app-label" />
                    <select id="account_type" v-model="form.account_type" class="app-input">
                        <option value="">اختر النوع</option>
                        <option v-for="type in accountTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.account_type" />
                </div>

                <div>
                    <InputLabel for="status" value="الحالة" class="app-label" />
                    <select id="status" v-model="form.status" class="app-input">
                        <option value="">اختر الحالة</option>
                        <option v-for="status in accountStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.status" />
                </div>

                <div class="xl:col-span-2">
                    <InputLabel for="beneficiary_name" value="اسم المستفيد" class="app-label" />
                    <input id="beneficiary_name" v-model="form.beneficiary_name" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.beneficiary_name" />
                </div>

                <div>
                    <InputLabel for="currency" value="العملة" class="app-label" />
                    <select id="currency" v-model="form.currency" class="app-input">
                        <option value="">اختر العملة</option>
                        <option v-for="currency in currencies" :key="currency.value" :value="currency.value">{{ currency.label }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.currency" />
                </div>

                <div>
                    <InputLabel for="opening_balance" value="الرصيد الافتتاحي" class="app-label" />
                    <input id="opening_balance" v-model="form.opening_balance" type="number" step="0.01" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.opening_balance" />
                </div>

                <div>
                    <InputLabel for="account_number" value="رقم الحساب" class="app-label" />
                    <input id="account_number" v-model="form.account_number" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.account_number" />
                </div>

                <div>
                    <InputLabel for="iban" value="IBAN" class="app-label" />
                    <input id="iban" v-model="form.iban" type="text" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.iban" />
                </div>

                <div class="md:col-span-2 xl:col-span-4">
                    <InputLabel for="bank_name" value="اسم البنك أو الجهة" class="app-label" />
                    <input id="bank_name" v-model="form.bank_name" type="text" class="app-input" />
                    <InputError class="mt-2" :message="form.errors.bank_name" />
                </div>
            </div>

            <div>
                <InputLabel for="notes" value="ملاحظات" class="app-label" />
                <textarea id="notes" v-model="form.notes" rows="4" class="app-input resize-y" />
                <InputError class="mt-2" :message="form.errors.notes" />
            </div>

            <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4 text-sm leading-7 text-slate-600">
                الرصيد الحالي للحساب يُحسب آليًا من الرصيد الافتتاحي والحركات الداخلة والخارجة، ولا يعتمد على تعديل مباشر غير موثق.
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <PrimaryButton class="app-button border-0 shadow-none" :disabled="form.processing">
                    {{ submitLabel }}
                </PrimaryButton>
                <Link :href="route('company-accounts.index')" class="app-button-secondary">إلغاء</Link>
            </div>
        </section>
    </form>
</template>
