<script setup>
import { mainNavigation, plannedModules } from '@/constants/navigation';
import { route } from '@/lib/route';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowUpLeft } from 'lucide-vue-next';
import { computed } from 'vue';

defineEmits(['navigate']);

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);
const userRole = computed(() => user.value?.role ?? 'staff');

const visibleNavigation = computed(() =>
    mainNavigation.filter((item) => !item.roles || item.roles.includes(userRole.value)),
);

const visiblePlannedModules = computed(() =>
    userRole.value === 'client' ? [] : plannedModules,
);

const navigationGroupConfig = [
    {
        key: 'main',
        label: 'الرئيسية',
        routes: ['dashboard'],
    },
    {
        key: 'relationships',
        label: 'العلاقات',
        routes: ['clients.index'],
    },
    {
        key: 'projects',
        label: 'المشاريع',
        routes: ['projects.index', 'change-requests.index'],
    },
    {
        key: 'sales',
        label: 'المبيعات',
        routes: ['quotations.index', 'contracts.index'],
    },
    {
        key: 'finance',
        label: 'المالية',
        routes: ['claims.index', 'invoices.index', 'company-accounts.index'],
    },
    {
        key: 'settings',
        label: 'الإعدادات',
        routes: ['departments.index'],
    },
];

const navigationGroups = computed(() =>
    navigationGroupConfig
        .map((group) => ({
            ...group,
            items: visibleNavigation.value.filter((item) => group.routes.includes(item.routeName)),
        }))
        .filter((group) => group.items.length),
);

const normalizePath = (url) => {
    if (!url) {
        return '/';
    }

    try {
        const parsedUrl = new URL(url, window.location.origin);

        return parsedUrl.pathname.replace(/\/+$/, '') || '/';
    } catch {
        return String(url).split('?')[0].split('#')[0].replace(/\/+$/, '') || '/';
    }
};

const currentPath = computed(() => normalizePath(page.url ?? window.location.pathname));

const patternMatchesPath = (pattern) => {
    if (!pattern) {
        return false;
    }

    if (pattern === 'home') {
        return currentPath.value === '/';
    }

    const routePrefix = String(pattern).replace(/\.\*$/, '').replace(/\./g, '-');
    const pathPrefix = `/${routePrefix}`;

    return currentPath.value === pathPrefix || currentPath.value.startsWith(`${pathPrefix}/`);
};

const itemPathMatches = (item) => {
    const targetPath = normalizePath(route(item.routeName));

    return currentPath.value === targetPath || (targetPath !== '/' && currentPath.value.startsWith(`${targetPath}/`));
};

const isCurrent = (item) => {
    const items = Array.isArray(item.current) ? item.current : [item.current];

    return itemPathMatches(item) || items.some((pattern) => patternMatchesPath(pattern) || route().current(pattern));
};
</script>

<template>
    <div class="flex h-full min-h-0 flex-col overflow-y-auto overflow-x-hidden overscroll-contain px-4 pb-[calc(5.5rem+env(safe-area-inset-bottom))] pt-4 sm:px-5 sm:pb-20 sm:pt-5">
        <section class="space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-black text-slate-900">
                    التنقل الرئيسي
                </h2>
                <span class="app-sidebar-chip">
                    جاهز
                </span>
            </div>

            <div class="space-y-3.5">
                <div
                    v-for="group in navigationGroups"
                    :key="group.key"
                    class="space-y-1.5"
                >
                    <div class="px-1 text-[11px] font-black tracking-[0.12em] text-slate-500/90">
                        {{ group.label }}
                    </div>

                    <nav class="space-y-1.5">
                        <Link
                            v-for="item in group.items"
                            :key="item.routeName"
                            :href="route(item.routeName)"
                            class="app-sidebar-link"
                            :class="{ 'app-sidebar-link-active': isCurrent(item) }"
                            :aria-current="isCurrent(item) ? 'page' : undefined"
                            @click="$emit('navigate')"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="app-sidebar-link__icon">
                                    <component
                                        :is="item.icon"
                                        class="h-5 w-5"
                                    />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-black leading-6">
                                        {{ item.label }}
                                    </p>
                                    <p
                                        class="hidden text-xs leading-6 lg:block"
                                        :class="isCurrent(item) ? 'text-white/85' : 'text-slate-500'"
                                    >
                                        {{ item.description }}
                                    </p>
                                </div>
                            </div>

                            <ArrowUpLeft class="h-4 w-4 shrink-0 opacity-60" />
                        </Link>
                    </nav>
                </div>
            </div>
        </section>

        <section
            v-if="visiblePlannedModules.length"
            class="mt-5 space-y-3"
        >
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-black text-slate-900">
                    وحدات قادمة
                </h2>
                <span class="app-sidebar-chip">
                    على مراحل
                </span>
            </div>

            <div class="space-y-2">
                <div
                    v-for="item in visiblePlannedModules"
                    :key="item.label"
                    class="rounded-[20px] border border-white/60 bg-white/60 px-4 py-3 backdrop-blur-xl"
                >
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-[16px] bg-slate-100 text-slate-700">
                            <component
                                :is="item.icon"
                                class="h-5 w-5"
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900">
                                {{ item.label }}
                            </p>
                            <p class="hidden text-xs leading-6 text-slate-500 lg:block">
                                {{ item.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
