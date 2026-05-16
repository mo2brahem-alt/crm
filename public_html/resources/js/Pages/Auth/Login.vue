<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Project Manager" />

        <div class="app-surface auth-login-card px-6 py-7 sm:px-8 sm:py-9">
            <div class="mb-8">
                <span class="auth-login-chip">
                    بوابة الدخول
                </span>

                <h2 class="mt-4 text-3xl font-black text-slate-950 sm:text-[2.2rem]">
                    تسجيل الدخول إلى النظام
                </h2>

                <p class="mt-3 text-sm leading-7 text-slate-600 sm:text-base">
                    أدخل بيانات الحساب للوصول إلى المشاريع والمستندات والعمليات اليومية داخل المنصة.
                </p>
            </div>

            <div
                v-if="status"
                class="mb-5 rounded-[22px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700"
            >
                {{ status }}
            </div>

            <form class="space-y-5" @submit.prevent="submit">
                <div>
                    <InputLabel
                        for="email"
                        value="البريد الإلكتروني"
                        class="app-label"
                    />

                    <TextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="app-input mt-2 block w-full"
                        required
                        autofocus
                        autocomplete="username"
                        dir="ltr"
                        placeholder="name@company.com"
                    />

                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <InputLabel
                            for="password"
                            value="كلمة المرور"
                            class="app-label"
                        />

                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-xs font-semibold text-slate-500 underline decoration-slate-300 underline-offset-4 transition hover:text-slate-900"
                        >
                            نسيت كلمة المرور؟
                        </Link>
                    </div>

                    <TextInput
                        id="password"
                        v-model="form.password"
                        type="password"
                        class="app-input mt-2 block w-full"
                        required
                        autocomplete="current-password"
                        dir="ltr"
                        placeholder="••••••••"
                    />

                    <InputError class="mt-2" :message="form.errors.password" />
                </div>

                <label class="flex items-center justify-between gap-3 rounded-[20px] border border-slate-200/80 bg-white/65 px-4 py-3">
                    <span class="text-sm font-medium text-slate-600">
                        تذكرني على هذا الجهاز
                    </span>

                    <Checkbox
                        name="remember"
                        v-model:checked="form.remember"
                    />
                </label>

                <PrimaryButton
                    class="app-button w-full justify-center border-0 py-3 text-base shadow-none"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    تسجيل الدخول
                </PrimaryButton>
            </form>
        </div>
    </GuestLayout>
</template>

<style scoped>
.auth-login-card {
    background:
        linear-gradient(180deg, rgba(255, 255, 255, 0.96), rgba(255, 255, 255, 0.84)),
        rgba(255, 255, 255, 0.84);
    box-shadow:
        0 32px 80px -46px rgba(15, 23, 42, 0.52),
        inset 0 1px 0 rgba(255, 255, 255, 0.95);
}

.auth-login-chip {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 0.55rem 0.95rem;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.2em;
    color: #0f766e;
    background: linear-gradient(180deg, rgba(204, 251, 241, 0.95), rgba(240, 253, 250, 0.82));
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
}
</style>
