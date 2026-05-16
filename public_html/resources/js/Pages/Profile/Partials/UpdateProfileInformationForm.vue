<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { route } from '@/lib/route';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const isClientUser = computed(() => user.value?.role === 'client' && user.value?.client_id);
const clientLogoPreview = ref(user.value?.client_logo_url ?? null);

const form = useForm({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
    client_logo: null,
});

const revokeBlobPreview = () => {
    if (clientLogoPreview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(clientLogoPreview.value);
    }
};

const handleClientLogoChange = (event) => {
    const file = event.target.files?.[0] ?? null;
    form.client_logo = file;

    revokeBlobPreview();
    clientLogoPreview.value = file ? URL.createObjectURL(file) : (user.value?.client_logo_url ?? null);
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        _method: 'patch',
    })).post(route('profile.update'), {
        forceFormData: true,
    });
};

onBeforeUnmount(() => {
    revokeBlobPreview();
});
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                بيانات الحساب
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                حدّث اسمك وبريدك الإلكتروني، ويمكن للعميل رفع صورته من هنا أيضًا.
            </p>
        </header>

        <form
            class="mt-6 space-y-6"
            @submit.prevent="submit"
        >
            <div v-if="isClientUser" class="space-y-4 rounded-lg border border-slate-200 bg-slate-50 p-4">
                <div>
                    <InputLabel for="client_logo" value="صورة العميل" />
                    <input
                        id="client_logo"
                        type="file"
                        class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm file:me-4 file:rounded-md file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:font-semibold file:text-white"
                        accept=".jpg,.jpeg,.png,.webp,.svg"
                        @change="handleClientLogoChange"
                    />
                    <InputError class="mt-2" :message="form.errors.client_logo" />
                </div>

                <div>
                    <p class="text-sm font-medium text-slate-700">
                        المعاينة الحالية
                    </p>
                    <div
                        v-if="clientLogoPreview"
                        class="mt-3 w-full overflow-hidden rounded-xl border border-slate-200 bg-white p-3"
                    >
                        <img
                            :src="clientLogoPreview"
                            alt="صورة العميل"
                            class="h-40 w-full object-contain"
                        />
                    </div>
                    <p v-else class="mt-3 text-sm text-slate-500">
                        لا توجد صورة مرفوعة لهذا العميل بعد.
                    </p>
                </div>
            </div>

            <div>
                <InputLabel for="name" value="الاسم" />

                <TextInput
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="mt-1 block w-full"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="البريد الإلكتروني" />

                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user?.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800">
                    بريدك الإلكتروني غير موثق.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        اضغط هنا لإعادة إرسال رسالة التوثيق.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    تم إرسال رابط توثيق جديد إلى بريدك الإلكتروني.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">حفظ</PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-gray-600"
                    >
                        تم الحفظ.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
