<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { route } from '@/lib/route';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    departments: {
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
    status: props.filters.status ?? '',
});

const hasFilters = computed(() => Boolean(filterState.search || filterState.status));

const applyFilters = () => {
    router.get(
        route('departments.index'),
        {
            search: filterState.search || undefined,
            status: filterState.status || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const clearFilters = () => {
    filterState.search = '';
    filterState.status = '';
    applyFilters();
};

const destroyDepartment = (department) => {
    if (!window.confirm(`Delete ${department.name}?`)) {
        return;
    }

    router.delete(route('departments.destroy', department.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Departments" />

    <div class="space-y-8">
        <PageHeader
            title="Departments"
            description="The first ERP module is structured as a clean Inertia CRUD flow, ready to be copied for future modules."
        >
            <template #actions>
                <Link
                    :href="route('departments.create')"
                    class="app-button"
                >
                    New Department
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-3">
            <article class="app-surface p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">
                    Total
                </p>
                <p class="mt-3 text-3xl font-black text-slate-900">
                    {{ stats.total }}
                </p>
            </article>
            <article class="app-surface p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">
                    Active
                </p>
                <p class="mt-3 text-3xl font-black text-emerald-700">
                    {{ stats.active }}
                </p>
            </article>
            <article class="app-surface p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">
                    Inactive
                </p>
                <p class="mt-3 text-3xl font-black text-amber-700">
                    {{ stats.inactive }}
                </p>
            </article>
        </div>

        <section class="app-surface p-6">
            <form
                class="grid gap-4 lg:grid-cols-[1.5fr,0.7fr,auto]"
                @submit.prevent="applyFilters"
            >
                <div>
                    <label
                        for="search"
                        class="app-label"
                    >
                        Search
                    </label>
                    <input
                        id="search"
                        v-model="filterState.search"
                        type="text"
                        class="app-input"
                        placeholder="Search by name, code, or manager"
                    />
                </div>

                <div>
                    <label
                        for="status"
                        class="app-label"
                    >
                        Status
                    </label>
                    <select
                        id="status"
                        v-model="filterState.status"
                        class="app-input"
                    >
                        <option value="">
                            All statuses
                        </option>
                        <option value="active">
                            Active
                        </option>
                        <option value="inactive">
                            Inactive
                        </option>
                    </select>
                </div>

                <div class="flex flex-wrap items-end gap-3">
                    <button
                        type="submit"
                        class="app-button"
                    >
                        Apply
                    </button>
                    <button
                        v-if="hasFilters"
                        type="button"
                        class="app-button-secondary"
                        @click="clearFilters"
                    >
                        Reset
                    </button>
                </div>
            </form>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">
                    Department Directory
                </h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ departments.total }} record(s) available in the current workspace.
                </p>
            </div>

            <div
                v-if="departments.data.length"
                class="app-table-scroll"
            >
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
                                Department
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
                                Manager
                            </th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
                                Status
                            </th>
                            <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr
                            v-for="department in departments.data"
                            :key="department.id"
                            class="align-top"
                        >
                            <td class="px-6 py-5">
                                <p class="font-semibold text-slate-900">
                                    {{ department.name }}
                                </p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ department.code }} • Created {{ department.created_at }}
                                </p>
                                <p
                                    v-if="department.notes"
                                    class="mt-3 max-w-xl text-sm leading-6 text-slate-600"
                                >
                                    {{ department.notes }}
                                </p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-700">
                                {{ department.manager_name || 'Not assigned' }}
                            </td>
                            <td class="px-6 py-5">
                                <span
                                    class="status-pill"
                                    :class="department.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                                >
                                    {{ department.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-5">
                                <div class="flex justify-end gap-2">
                                    <Link
                                        :href="route('departments.edit', department.id)"
                                        class="app-button-secondary px-3 py-2"
                                    >
                                        Edit
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                                        @click="destroyDepartment(department)"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-else
                class="px-6 py-16 text-center"
            >
                <p class="text-lg font-semibold text-slate-900">
                    No matching departments
                </p>
                <p class="mt-2 text-sm text-slate-600">
                    Adjust the filters or create a new department to get started.
                </p>
            </div>
        </section>

        <div class="flex justify-end">
            <PaginationLinks :links="departments.links" />
        </div>
    </div>
</template>

