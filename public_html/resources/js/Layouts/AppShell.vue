<script setup>
import AppSidebar from '@/Components/AppSidebar.vue';
import AppTopbar from '@/Components/AppTopbar.vue';
import MotionPanel from '@/Components/ui/MotionPanel.vue';
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
const sidebarOpen = ref(false);
</script>

<template>
    <div class="min-h-screen lg:flex lg:flex-row-reverse">
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
            <div class="absolute inset-x-0 top-0 h-80 app-shell-backdrop" />
            <div class="absolute right-[-8rem] top-16 h-72 w-72 rounded-full bg-teal-400/10 blur-3xl" />
            <div class="absolute left-[-6rem] top-52 h-64 w-64 rounded-full bg-sky-400/10 blur-3xl" />
            <div class="absolute bottom-[-7rem] left-1/3 h-72 w-72 rounded-full bg-cyan-300/10 blur-3xl" />
        </div>

        <transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="sidebarOpen"
                class="fixed inset-0 z-40 bg-slate-950/18 backdrop-blur-[3px] lg:hidden"
                @click="sidebarOpen = false"
            />
        </transition>

        <aside class="hidden h-screen w-[19rem] shrink-0 overflow-hidden border-l border-white/55 bg-white/25 shadow-[18px_0_70px_-58px_rgba(15,23,42,0.55)] backdrop-blur-2xl lg:sticky lg:top-0 lg:order-2 lg:block xl:w-[20rem]">
            <AppSidebar />
        </aside>

        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-4 scale-95 opacity-0"
            enter-to-class="translate-y-0 scale-100 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="translate-y-0 scale-100 opacity-100"
            leave-to-class="translate-y-4 scale-95 opacity-0"
        >
            <aside
                v-if="sidebarOpen"
                class="fixed left-1/2 top-1/2 z-50 flex max-h-[min(86dvh,48rem)] w-[min(calc(100vw-1.5rem),25rem)] -translate-x-1/2 -translate-y-1/2 flex-col overflow-hidden rounded-[34px] border border-white/60 bg-white/92 shadow-[0_30px_90px_-40px_rgba(15,23,42,0.55)] backdrop-blur-2xl lg:hidden"
            >
                <AppSidebar @navigate="sidebarOpen = false" />
            </aside>
        </transition>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col lg:order-1">
            <AppTopbar @toggle-sidebar="sidebarOpen = true" />

            <main
                :key="page.url"
                class="flex-1 px-4 py-6 sm:px-6 lg:px-8"
                v-motion
                :initial="{ opacity: 0, y: 18, filter: 'blur(10px)' }"
                :enter="{ opacity: 1, y: 0, filter: 'blur(0px)', transition: { duration: 420 } }"
            >
                <MotionPanel
                    v-if="flash.success"
                    as="div"
                    class="app-flash app-flash-success"
                    :delay="50"
                >
                    {{ flash.success }}
                </MotionPanel>

                <MotionPanel
                    v-if="flash.error"
                    as="div"
                    class="app-flash app-flash-error"
                    :delay="70"
                >
                    {{ flash.error }}
                </MotionPanel>

                <MotionPanel
                    v-if="flash.info"
                    as="div"
                    class="app-flash app-flash-info"
                    :delay="90"
                >
                    {{ flash.info }}
                </MotionPanel>

                <div class="mx-auto max-w-7xl">
                    <slot />
                </div>
            </main>

            <footer class="px-4 pb-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    <div class="rounded-[28px] border border-white/55 bg-white/55 px-5 py-4 text-center shadow-[0_20px_60px_-42px_rgba(15,23,42,0.35)] backdrop-blur-xl">
                        <p class="text-sm font-semibold text-slate-700">
                            جميع حقوق الملكية محفوظة © {{ new Date().getFullYear() }} لشركة
                            <span class="font-black text-teal-700">infinity-4tech.com</span>
                        </p>
                    </div>
                </div>
            </footer>
        </div>
    </div>
</template>
