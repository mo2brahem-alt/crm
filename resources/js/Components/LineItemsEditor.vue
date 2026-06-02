<script setup>
import InputError from '@/Components/InputError.vue';
import { Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    items: {
        type: Array,
        required: true,
    },
    errors: {
        type: Object,
        required: true,
    },
});

const addItem = () => {
    props.items.push({
        item_name: '',
        description: '',
        quantity: 1,
        unit_price: 0,
    });
};

const removeItem = (index) => {
    if (props.items.length === 1) {
        props.items.splice(index, 1, {
            item_name: '',
            description: '',
            quantity: 1,
            unit_price: 0,
        });

        return;
    }

    props.items.splice(index, 1);
};

const lineTotal = (item) => Number(item.quantity || 0) * Number(item.unit_price || 0);
</script>

<template>
    <section class="app-surface p-6 sm:p-8">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-black text-slate-900">البنود</h2>
                <p class="mt-1 text-sm text-slate-600">أضف البنود الأساسية مع الكمية وسعر الوحدة، وسيتم احتساب الإجماليات تلقائيًا.</p>
            </div>

            <button type="button" class="app-button" @click="addItem">
                <Plus class="h-4 w-4" />
                إضافة بند
            </button>
        </div>

        <div class="mt-6 space-y-4">
            <article
                v-for="(item, index) in items"
                :key="index"
                class="rounded-3xl border border-slate-200 bg-slate-50 p-4"
            >
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-[1.2fr,1fr,0.5fr,0.6fr,auto]">
                    <div>
                        <label class="app-label">اسم البند</label>
                        <input v-model="item.item_name" type="text" class="app-input" />
                        <InputError class="mt-2" :message="errors[`items.${index}.item_name`]" />
                    </div>

                    <div>
                        <label class="app-label">الوصف</label>
                        <input v-model="item.description" type="text" class="app-input" />
                        <InputError class="mt-2" :message="errors[`items.${index}.description`]" />
                    </div>

                    <div>
                        <label class="app-label">الكمية</label>
                        <input v-model="item.quantity" type="number" min="0.01" step="0.01" class="app-input" dir="ltr" />
                        <InputError class="mt-2" :message="errors[`items.${index}.quantity`]" />
                    </div>

                    <div>
                        <label class="app-label">سعر الوحدة</label>
                        <input v-model="item.unit_price" type="number" min="0" step="0.01" class="app-input" dir="ltr" />
                        <InputError class="mt-2" :message="errors[`items.${index}.unit_price`]" />
                    </div>

                    <div class="flex items-end">
                        <button type="button" class="inline-flex h-11 items-center justify-center rounded-2xl border border-rose-200 px-4 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="removeItem(index)">
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div class="mt-4 rounded-2xl border border-white bg-white px-4 py-3 text-sm text-slate-700">
                    إجمالي البند: <span class="font-bold" dir="ltr">{{ lineTotal(item).toFixed(2) }}</span>
                </div>
            </article>
        </div>
    </section>
</template>
