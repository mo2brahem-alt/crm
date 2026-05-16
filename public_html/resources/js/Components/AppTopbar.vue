<script setup>
import NotificationCenter from '@/Components/Notifications/NotificationCenter.vue';
import { formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    LayoutGrid,
    LogOut,
    Menu,
    Sparkles,
    UserCircle2,
} from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits(['toggle-sidebar']);

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);
const branding = computed(() => page.props.branding ?? {});
const currentDate = computed(() => formatDate(new Date(), { weekday: 'long' }));
const userImageUrl = computed(() => user.value?.client_logo_url ?? null);
const userInitial = computed(() => (user.value?.name ?? 'U').trim().charAt(0).toUpperCase());
</script>

<template>
    <header class="sticky top-0 z-30 px-3 pt-3 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl rounded-[28px] border border-white/55 bg-white/55 shadow-[0_20px_60px_-40px_rgba(15,23,42,0.45)] backdrop-blur-2xl">
            <div class="flex items-center justify-between gap-2 px-3 py-3 sm:gap-4 sm:px-6 sm:py-4">
                <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                    <button
                        type="button"
                        class="flex h-11 w-11 items-center justify-center rounded-[18px] border border-white/70 bg-white/70 text-slate-700 shadow-sm lg:hidden"
                        @click="$emit('toggle-sidebar')"
                    >
                        <Menu class="h-5 w-5" />
                    </button>

                    <Link
                        :href="route('dashboard')"
                        class="flex min-w-0 items-center gap-3 rounded-[20px] border border-white/65 bg-white/65 px-3 py-2.5 text-slate-900 shadow-sm"
                    >
                        <div class="hidden h-10 w-10 items-center justify-center overflow-hidden rounded-[16px] border border-white/70 bg-white/70 p-2 sm:flex">
                            <img
                                v-if="branding.logo_url"
                                :src="branding.logo_url"
                                :alt="branding.name || 'Logo'"
                                class="h-full w-full object-contain"
                            >
                            <span v-else class="text-sm font-black text-slate-900">PM</span>
                        </div>

                        <div class="min-w-0">
                            <div class="hidden items-center gap-2 rounded-full border border-white/70 bg-white/55 px-3 py-1 text-[11px] font-bold tracking-[0.2em] text-teal-700 sm:inline-flex">
                                <Sparkles class="h-3.5 w-3.5" />
                                {{ branding.tagline || 'Smart Solutions' }}
                            </div>
                            <h2 class="truncate text-sm font-black text-slate-950 sm:mt-2 sm:text-xl">
                                {{ branding.name || 'Project Manager' }}
                            </h2>
                        </div>
                    </Link>
                </div>

                <div class="flex items-center gap-2">
                    <div class="hidden items-center gap-3 rounded-[20px] border border-white/65 bg-white/65 px-4 py-3 md:flex">
                        <CalendarDays class="h-4 w-4 text-teal-700" />
                        <span class="text-sm font-semibold text-slate-600">
                            {{ currentDate }}
                        </span>
                    </div>

                    <Link
                        :href="route('dashboard')"
                        class="hidden min-h-11 items-center gap-2 rounded-[18px] border border-white/65 bg-white/65 px-4 text-sm font-semibold text-slate-700 transition hover:bg-white md:inline-flex"
                    >
                        <LayoutGrid class="h-4 w-4" />
                        الرئيسية
                    </Link>

                    <NotificationCenter />

                    <Link
                        :href="route('profile.edit')"
                        class="inline-flex min-h-11 items-center gap-2 rounded-[18px] border border-white/65 bg-white/65 px-3 text-sm font-semibold text-slate-700 transition hover:bg-white"
                    >
                        <img
                            v-if="userImageUrl"
                            :src="userImageUrl"
                            :alt="user?.name || 'الحساب'"
                            class="h-8 w-8 rounded-full border border-slate-200 object-cover"
                        >
                        <div
                            v-else
                            class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-black text-slate-700"
                        >
                            <span v-if="user?.name">{{ userInitial }}</span>
                            <UserCircle2
                                v-else
                                class="h-4 w-4"
                            />
                        </div>
                        <span class="hidden max-w-28 truncate sm:inline">
                            {{ user?.name || 'الحساب' }}
                        </span>
                    </Link>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="inline-flex min-h-11 items-center gap-2 rounded-[18px] bg-slate-950 px-4 text-sm font-semibold text-white shadow-[0_18px_34px_-18px_rgba(15,23,42,0.55)] transition hover:bg-rose-700"
                    >
                        <LogOut class="h-4 w-4" />
                        <span class="hidden sm:inline">
                            خروج
                        </span>
                    </Link>
                </div>
            </div>
        </div>
    </header>
</template>
