<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { route } from '@/lib/route';
import { Link } from '@inertiajs/vue3';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'Save Department',
    },
});

defineEmits(['submit']);
</script>

<template>
    <form
        class="app-surface space-y-8 p-6 sm:p-8"
        @submit.prevent="$emit('submit')"
    >
        <div class="grid gap-6 md:grid-cols-2">
            <div>
                <InputLabel
                    for="name"
                    value="Department Name"
                    class="app-label"
                />
                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="app-input"
                    placeholder="Finance"
                    autofocus
                />
                <InputError
                    class="mt-2"
                    :message="form.errors.name"
                />
            </div>

            <div>
                <InputLabel
                    for="code"
                    value="Department Code"
                    class="app-label"
                />
                <input
                    id="code"
                    v-model="form.code"
                    type="text"
                    class="app-input uppercase"
                    placeholder="FIN"
                />
                <InputError
                    class="mt-2"
                    :message="form.errors.code"
                />
            </div>

            <div>
                <InputLabel
                    for="manager_name"
                    value="Manager Name"
                    class="app-label"
                />
                <input
                    id="manager_name"
                    v-model="form.manager_name"
                    type="text"
                    class="app-input"
                    placeholder="Omar Khaled"
                />
                <InputError
                    class="mt-2"
                    :message="form.errors.manager_name"
                />
            </div>

            <div class="flex items-end">
                <label class="flex w-full items-center gap-3 rounded-3xl border border-slate-200 bg-slate-50 px-4 py-4">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="h-5 w-5 rounded border-slate-300 text-teal-700 focus:ring-teal-600"
                    />
                    <div>
                        <p class="font-semibold text-slate-900">
                            Department is active
                        </p>
                        <p class="text-sm text-slate-600">
                            Active departments are highlighted as ready for operations.
                        </p>
                    </div>
                </label>
            </div>
        </div>

        <div>
            <InputLabel
                for="notes"
                value="Notes"
                class="app-label"
            />
            <textarea
                id="notes"
                v-model="form.notes"
                rows="5"
                class="app-input resize-y"
                placeholder="Optional operational notes, responsibilities, or rollout details."
            />
            <InputError
                class="mt-2"
                :message="form.errors.notes"
            />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <PrimaryButton
                :disabled="form.processing"
                class="app-button border-0 shadow-none"
            >
                {{ submitLabel }}
            </PrimaryButton>

            <Link
                :href="route('departments.index')"
                class="app-button-secondary"
            >
                Cancel
            </Link>
        </div>
    </form>
</template>
