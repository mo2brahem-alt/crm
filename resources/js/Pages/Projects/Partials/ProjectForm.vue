<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { formatCurrency } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    clients: {
        type: Array,
        required: true,
    },
    projectTypes: {
        type: Array,
        required: true,
    },
    projectStatuses: {
        type: Array,
        required: true,
    },
    projectCurrencies: {
        type: Array,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'حفظ المشروع',
    },
    currentLogoUrl: {
        type: String,
        default: null,
    },
});

defineEmits(['submit']);

const logoPreview = ref(props.currentLogoUrl);

const price = computed(() => Number(props.form.price || 0));
const cost = computed(() => Number(props.form.cost || 0));
const profit = computed(() => price.value - cost.value);
const profitPercentage = computed(() => (price.value > 0 ? ((profit.value / price.value) * 100) : 0));
const selectedCurrency = computed(() => props.form.currency || 'EGP');

const revokeBlobPreview = () => {
    if (logoPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(logoPreview.value);
    }
};

const handleLogoChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    props.form.logo = file;

    revokeBlobPreview();
    logoPreview.value = file ? URL.createObjectURL(file) : props.currentLogoUrl;
};

onBeforeUnmount(() => {
    revokeBlobPreview();
});
</script>

<template>
    <form
        class="space-y-8"
        @submit.prevent="$emit('submit')"
    >
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <InputLabel
                        for="client_id"
                        value="العميل"
                        class="app-label"
                    />
                    <select
                        id="client_id"
                        v-model="form.client_id"
                        class="app-input"
                    >
                        <option value="">
                            اختر العميل
                        </option>
                        <option
                            v-for="client in clients"
                            :key="client.id"
                            :value="client.id"
                        >
                            {{ client.name }}
                        </option>
                    </select>
                    <InputError
                        class="mt-2"
                        :message="form.errors.client_id"
                    />
                </div>

                <div>
                    <InputLabel
                        for="name"
                        value="اسم المشروع"
                        class="app-label"
                    />
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="app-input"
                        placeholder="منصة حجز إلكتروني"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.name"
                    />
                </div>

                <div>
                    <InputLabel
                        for="type"
                        value="نوع المشروع"
                        class="app-label"
                    />
                    <select
                        id="type"
                        v-model="form.type"
                        class="app-input"
                    >
                        <option value="">
                            اختر النوع
                        </option>
                        <option
                            v-for="type in projectTypes"
                            :key="type.value"
                            :value="type.value"
                        >
                            {{ type.label }}
                        </option>
                    </select>
                    <InputError
                        class="mt-2"
                        :message="form.errors.type"
                    />
                </div>

                <div>
                    <InputLabel
                        for="currency"
                        value="عملة المشروع"
                        class="app-label"
                    />
                    <select
                        id="currency"
                        v-model="form.currency"
                        class="app-input"
                    >
                        <option value="">
                            اختر العملة
                        </option>
                        <option
                            v-for="currency in projectCurrencies"
                            :key="currency.value"
                            :value="currency.value"
                        >
                            {{ currency.label }}
                        </option>
                    </select>
                    <InputError
                        class="mt-2"
                        :message="form.errors.currency"
                    />
                </div>

                <div>
                    <InputLabel
                        for="status"
                        value="حالة المشروع"
                        class="app-label"
                    />
                    <select
                        id="status"
                        v-model="form.status"
                        class="app-input"
                    >
                        <option value="">
                            اختر الحالة
                        </option>
                        <option
                            v-for="status in projectStatuses"
                            :key="status.value"
                            :value="status.value"
                        >
                            {{ status.label }}
                        </option>
                    </select>
                    <InputError
                        class="mt-2"
                        :message="form.errors.status"
                    />
                </div>
            </div>

            <div>
                <InputLabel
                    for="description"
                    value="وصف المشروع"
                    class="app-label"
                />
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="5"
                    class="app-input resize-y"
                    placeholder="ملخص واضح للنطاق والأهداف والمخرجات المتوقعة."
                />
                <InputError
                    class="mt-2"
                    :message="form.errors.description"
                />
            </div>
        </section>

        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <InputLabel
                        for="price"
                        value="سعر المشروع"
                        class="app-label"
                    />
                    <input
                        id="price"
                        v-model="form.price"
                        type="number"
                        min="0"
                        step="0.01"
                        class="app-input"
                        dir="ltr"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.price"
                    />
                </div>

                <div>
                    <InputLabel
                        for="cost"
                        value="تكلفة المشروع"
                        class="app-label"
                    />
                    <input
                        id="cost"
                        v-model="form.cost"
                        type="number"
                        min="0"
                        step="0.01"
                        class="app-input"
                        dir="ltr"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.cost"
                    />
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">
                        الربح المحسوب
                    </p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900">
                        {{ formatCurrency(profit, selectedCurrency) }}
                    </p>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <p class="text-sm font-semibold text-slate-600">
                        نسبة الربح
                    </p>
                    <p class="metric-value mt-3 text-2xl font-black text-slate-900">
                        {{ profitPercentage.toFixed(2) }}%
                    </p>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <div>
                    <InputLabel
                        for="start_date"
                        value="تاريخ البداية"
                        class="app-label"
                    />
                    <input
                        id="start_date"
                        v-model="form.start_date"
                        type="date"
                        class="app-input"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.start_date"
                    />
                </div>

                <div>
                    <InputLabel
                        for="expected_delivery_date"
                        value="تاريخ التسليم المتوقع"
                        class="app-label"
                    />
                    <input
                        id="expected_delivery_date"
                        v-model="form.expected_delivery_date"
                        type="date"
                        class="app-input"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.expected_delivery_date"
                    />
                </div>

                <div>
                    <InputLabel
                        for="actual_delivery_date"
                        value="تاريخ التسليم الفعلي"
                        class="app-label"
                    />
                    <input
                        id="actual_delivery_date"
                        v-model="form.actual_delivery_date"
                        type="date"
                        class="app-input"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.actual_delivery_date"
                    />
                </div>
            </div>
        </section>

        <section class="app-surface space-y-6 p-6 sm:p-8">
            <div class="grid gap-6 lg:grid-cols-[0.9fr,1.1fr]">
                <div>
                    <InputLabel
                        for="logo"
                        value="شعار المشروع"
                        class="app-label"
                    />
                    <input
                        id="logo"
                        type="file"
                        class="app-input file:me-4 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white"
                        accept=".jpg,.jpeg,.png,.webp,.svg"
                        @change="handleLogoChange"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.logo"
                    />
                </div>

                <div class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 p-4">
                    <p class="text-sm font-semibold text-slate-700">
                        معاينة الشعار
                    </p>
                    <div
                        v-if="logoPreview"
                        class="mt-4 overflow-hidden rounded-3xl border border-slate-200 bg-white p-4"
                    >
                        <img
                            :src="logoPreview"
                            alt="معاينة الشعار"
                            class="h-40 w-full object-contain"
                        />
                    </div>
                    <p v-else class="mt-4 text-sm text-slate-500">
                        لم يتم اختيار شعار بعد.
                    </p>
                </div>
            </div>

            <div>
                <InputLabel
                    for="notes"
                    value="ملاحظات"
                    class="app-label"
                />
                <textarea
                    id="notes"
                    v-model="form.notes"
                    rows="5"
                    class="app-input resize-y"
                    placeholder="تعليقات داخلية، ملاحظات تنفيذية، أو بنود خاصة بالمشروع."
                />
                <InputError
                    class="mt-2"
                    :message="form.errors.notes"
                />
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <PrimaryButton
                    class="app-button border-0 shadow-none"
                    :disabled="form.processing"
                >
                    {{ submitLabel }}
                </PrimaryButton>

                <Link
                    :href="route('projects.index')"
                    class="app-button-secondary"
                >
                    إلغاء
                </Link>
            </div>
        </section>
    </form>
</template>
