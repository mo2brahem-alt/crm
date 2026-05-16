<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import StatCard from '@/Components/StatCard.vue';
import AppShell from '@/Layouts/AppShell.vue';
import DataTableShell from '@/Components/ui/DataTableShell.vue';
import FilterToolbar from '@/Components/ui/FilterToolbar.vue';
import { formatDate, formatNumber } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { FolderKanban, Plus, Users } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    clients: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        required: true,
    },
});

const filterState = reactive({
    search: props.filters.search ?? '',
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const hasFilters = computed(() => Boolean(filterState.search));

const applyFilters = () => {
    router.get(
        route('clients.index'),
        {
            search: filterState.search || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    filterState.search = '';
    applyFilters();
};

const destroyClient = (client) => {
    if (!window.confirm(`هل تريد حذف العميل ${client.name}؟`)) {
        return;
    }

    router.delete(route('clients.destroy', client.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="العملاء" />

    <div class="space-y-8">
        <PageHeader
            eyebrow="إدارة العلاقات"
            title="العملاء"
            description="أضف عميلًا جديدًا أو استخدم البحث للوصول إلى ملف العميل ومشاريعه ومستنداته بسرعة."
        >
            <template #actions>
                <Link
                    v-if="canManage"
                    :href="route('clients.create')"
                    class="app-button"
                >
                    <Plus class="h-4 w-4" />
                    عميل جديد
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-2">
            <StatCard
                label="إجمالي العملاء"
                :value="formatNumber(stats.total)"
                hint="عدد ملفات العملاء المسجلة داخل النظام حاليًا."
                tone="slate"
            >
                <template #icon>
                    <Users class="h-5 w-5" />
                </template>
            </StatCard>

            <StatCard
                label="عملاء لديهم مشاريع"
                :value="formatNumber(stats.withProjects)"
                hint="عملاء مرتبطون فعليًا بسجل مشروع واحد على الأقل."
                tone="teal"
            >
                <template #icon>
                    <FolderKanban class="h-5 w-5" />
                </template>
            </StatCard>
        </div>

        <FilterToolbar
            title="بحث وتصفية"
            description="ابحث بسرعة بالاسم أو الشركة أو الهاتف أو البريد للوصول إلى العميل المطلوب دون ازدحام بصري."
        >
            <form
                class="grid gap-4 md:grid-cols-[1fr,auto]"
                @submit.prevent="applyFilters"
            >
                <div>
                    <label
                        for="search"
                        class="app-label"
                    >
                        بحث
                    </label>
                    <input
                        id="search"
                        v-model="filterState.search"
                        type="text"
                        class="app-input"
                        placeholder="ابحث بالاسم أو الشركة أو الهاتف أو البريد"
                    />
                </div>

                <div class="flex items-end gap-3">
                    <button
                        type="submit"
                        class="app-button"
                    >
                        تطبيق
                    </button>
                    <button
                        v-if="hasFilters"
                        type="button"
                        class="app-button-secondary"
                        @click="resetFilters"
                    >
                        إعادة ضبط
                    </button>
                </div>
            </form>
        </FilterToolbar>

        <DataTableShell
            title="قائمة العملاء"
            :description="`${clients.total} عميل/عملاء ضمن نتائج الصفحة الحالية.`"
        >
            <div
                v-if="clients.data.length"
                class="space-y-3 md:hidden"
            >
                <article
                    v-for="client in clients.data"
                    :key="`mobile-${client.id}`"
                    class="app-surface p-4"
                >
                    <div class="flex items-center gap-3">
                        <img
                            v-if="client.logo_url"
                            :src="client.logo_url"
                            :alt="client.name"
                            class="h-12 w-12 shrink-0 rounded-[18px] border border-slate-200 object-cover"
                        />
                        <div
                            v-else
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[18px] bg-slate-100 text-base font-black text-slate-700"
                        >
                            {{ client.name?.charAt(0) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-black text-slate-950">
                                {{ client.name }}
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <Link
                                    :href="route('clients.show', client.id)"
                                    class="app-button-secondary px-3 py-2"
                                >
                                    عرض
                                </Link>
                                <template v-if="canManage">
                                    <Link
                                        :href="route('clients.edit', client.id)"
                                        class="app-button-secondary px-3 py-2"
                                    >
                                        تعديل
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                        @click="destroyClient(client)"
                                    >
                                        حذف
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </article>
            </div>

            <div
                v-if="clients.data.length"
                class="hidden md:block app-table-scroll"
            >
                <table class="app-table">
                    <thead>
                        <tr>
                            <th>العميل</th>
                            <th>التواصل</th>
                            <th>المشاريع</th>
                            <th class="text-left">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="client in clients.data"
                            :key="client.id"
                        >
                            <td>
                                <div class="flex items-start gap-4">
                                    <img
                                        v-if="client.logo_url"
                                        :src="client.logo_url"
                                        :alt="client.name"
                                        class="h-14 w-14 rounded-[20px] border border-slate-200 object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-14 w-14 items-center justify-center rounded-[20px] bg-slate-100 text-lg font-black text-slate-700"
                                    >
                                        {{ client.name?.charAt(0) }}
                                    </div>

                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-950">
                                            {{ client.name }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-500">
                                            {{ client.company_name || 'بدون اسم شركة' }}
                                        </p>
                                        <p
                                            v-if="client.address"
                                            class="mt-2 text-sm leading-7 text-slate-600"
                                        >
                                            {{ client.address }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <p>{{ client.contact_person || 'غير محدد' }}</p>
                                <p
                                    class="mt-2"
                                    dir="ltr"
                                >
                                    {{ client.phone || 'لا يوجد هاتف' }}
                                </p>
                                <p
                                    class="mt-2"
                                    dir="ltr"
                                >
                                    {{ client.email || 'لا يوجد بريد' }}
                                </p>
                            </td>

                            <td>
                                <p>الإجمالي: {{ formatNumber(client.projects_count) }}</p>
                                <p class="mt-2">النشطة: {{ formatNumber(client.active_projects_count) }}</p>
                                <p class="mt-2 text-slate-500">أضيف في {{ formatDate(client.created_at) }}</p>
                            </td>

                            <td>
                                <div class="flex justify-start gap-2">
                                    <Link
                                        :href="route('clients.show', client.id)"
                                        class="app-button-secondary px-3 py-2"
                                    >
                                        عرض
                                    </Link>
                                    <template v-if="canManage">
                                        <Link
                                            :href="route('clients.edit', client.id)"
                                            class="app-button-secondary px-3 py-2"
                                        >
                                            تعديل
                                        </Link>
                                        <button
                                            type="button"
                                            class="rounded-[18px] border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                            @click="destroyClient(client)"
                                        >
                                            حذف
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-else
                class="px-6 py-10"
            >
                <EmptyState
                    title="لا يوجد عملاء حتى الآن"
                    description="أضف أول عميل مع بيانات التواصل الأساسية ليظهر بعد ذلك في العروض والمشاريع والعقود."
                >
                    <template #actions>
                        <Link
                            v-if="canManage"
                            :href="route('clients.create')"
                            class="app-button"
                        >
                            إضافة أول عميل
                        </Link>
                    </template>
                </EmptyState>
            </div>
        </DataTableShell>

        <div class="flex justify-end">
            <PaginationLinks :links="clients.links" />
        </div>
    </div>
</template>
