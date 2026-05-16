<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'حفظ العميل',
    },
    currentLogoUrl: {
        type: String,
        default: null,
    },
});

defineEmits(['submit']);

const logoPreview = ref(props.currentLogoUrl);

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
    <form class="space-y-8" @submit.prevent="$emit('submit')">
        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div class="grid gap-6 lg:grid-cols-[0.9fr,1.1fr]">
                <div>
                    <InputLabel for="logo" value="صورة العميل" class="app-label" />
                    <input
                        id="logo"
                        type="file"
                        class="app-input file:me-4 file:rounded-xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white"
                        accept=".jpg,.jpeg,.png,.webp,.svg"
                        @change="handleLogoChange"
                    />
                    <p class="mt-2 text-sm text-slate-500">
                        يمكنك رفع شعار الشركة أو صورة تعريفية للعميل.
                    </p>
                    <InputError class="mt-2" :message="form.errors.logo" />
                </div>

                <div class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 p-4">
                    <p class="text-sm font-semibold text-slate-700">معاينة الصورة</p>
                    <div
                        v-if="logoPreview"
                        class="mt-4 overflow-hidden rounded-3xl border border-slate-200 bg-white p-4"
                    >
                        <img
                            :src="logoPreview"
                            alt="معاينة صورة العميل"
                            class="h-40 w-full object-contain"
                        />
                    </div>
                    <p v-else class="mt-4 text-sm text-slate-500">
                        لم يتم اختيار صورة للعميل بعد.
                    </p>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <InputLabel for="name" value="اسم العميل" class="app-label" />
                    <input id="name" v-model="form.name" type="text" class="app-input" placeholder="أحمد محمد" autofocus />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="company_name" value="اسم الشركة" class="app-label" />
                    <input id="company_name" v-model="form.company_name" type="text" class="app-input" placeholder="شركة الرؤية الرقمية" />
                    <InputError class="mt-2" :message="form.errors.company_name" />
                </div>

                <div>
                    <InputLabel for="phone" value="الهاتف" class="app-label" />
                    <input id="phone" v-model="form.phone" type="text" class="app-input" placeholder="+20 100 000 0000" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>

                <div>
                    <InputLabel for="email" value="البريد الإلكتروني" class="app-label" />
                    <input id="email" v-model="form.email" type="email" class="app-input" placeholder="client@example.com" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div>
                    <InputLabel for="contact_person" value="مسؤول التواصل" class="app-label" />
                    <input id="contact_person" v-model="form.contact_person" type="text" class="app-input" placeholder="الأستاذة سارة" />
                    <InputError class="mt-2" :message="form.errors.contact_person" />
                </div>

                <div>
                    <InputLabel for="address" value="العنوان" class="app-label" />
                    <input id="address" v-model="form.address" type="text" class="app-input" placeholder="القاهرة - مصر" />
                    <InputError class="mt-2" :message="form.errors.address" />
                </div>
            </div>

            <div>
                <InputLabel for="notes" value="ملاحظات" class="app-label" />
                <textarea id="notes" v-model="form.notes" rows="5" class="app-input resize-y" placeholder="تفاصيل إضافية عن طبيعة التعامل أو الاتفاق مع العميل." />
                <InputError class="mt-2" :message="form.errors.notes" />
            </div>
        </section>

        <section class="app-surface space-y-8 p-6 sm:p-8">
            <div>
                <h2 class="text-xl font-black text-slate-900">حساب بوابة العميل</h2>
                <p class="mt-2 text-sm text-slate-600">املأ هذه البيانات إذا أردت إنشاء أو تحديث حساب دخول للعميل لمتابعة مشاريعه فقط. ترك كلمة المرور فارغة أثناء التعديل سيُبقيها كما هي.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <div>
                    <InputLabel for="portal_name" value="اسم الحساب" class="app-label" />
                    <input id="portal_name" v-model="form.portal_name" type="text" class="app-input" placeholder="عميل شركة الرؤية" />
                    <InputError class="mt-2" :message="form.errors.portal_name" />
                </div>

                <div>
                    <InputLabel for="portal_email" value="بريد الحساب" class="app-label" />
                    <input id="portal_email" v-model="form.portal_email" type="email" class="app-input" placeholder="portal@example.com" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.portal_email" />
                </div>

                <div>
                    <InputLabel for="portal_password" value="كلمة المرور" class="app-label" />
                    <input id="portal_password" v-model="form.portal_password" type="password" class="app-input" dir="ltr" />
                    <InputError class="mt-2" :message="form.errors.portal_password" />
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <PrimaryButton class="app-button border-0 shadow-none" :disabled="form.processing">
                {{ submitLabel }}
            </PrimaryButton>

            <Link :href="route('clients.index')" class="app-button-secondary">
                إلغاء
            </Link>
        </div>
    </form>
</template>
