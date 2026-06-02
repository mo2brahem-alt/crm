<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router } from '@inertiajs/vue3';
import { CreditCard, ReceiptText, WalletCards } from 'lucide-vue-next';
import { reactive } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    account: Object,
    summary: Object,
    transactions: Array,
    claims: Array,
    receipts: Array,
    filters: Object,
    clients: Array,
    projects: Array,
    transactionTypes: Array,
    claimStatuses: Array,
});

const filters = reactive({
    search: props.filters.search ?? '',
    client_id: props.filters.client_id ?? '',
    project_id: props.filters.project_id ?? '',
    transaction_type: props.filters.transaction_type ?? '',
    claim_status: props.filters.claim_status ?? '',
    from_date: props.filters.from_date ?? '',
    to_date: props.filters.to_date ?? '',
});

const applyFilters = () => {
    router.get(route('company-accounts.show', props.account.id), filters, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const toneByStatus = {
    active: 'emerald',
    suspended: 'amber',
    closed: 'slate',
};

const directionTone = {
    in: 'emerald',
    out: 'rose',
};
</script>

<template>
    <Head :title="account.name" />

    <div class="space-y-8">
        <PageHeader eyebrow="حسابات الشركة" :title="account.name" description="كشف حساب تفصيلي للحركات والمطالبات والإيصالات المرتبطة بهذا الحساب.">
            <template #actions>
                <Link :href="route('company-accounts.edit', account.id)" class="app-button-secondary">تعديل الحساب</Link>
                <Link :href="route('company-accounts.index')" class="app-button-secondary">العودة إلى القائمة</Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <StatCard label="الرصيد الحالي" :value="formatCurrency(account.current_balance, account.currency)" hint="الرصيد الحالي الناتج عن الرصيد الافتتاحي والحركات." tone="teal">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="إجمالي الداخل" :value="formatCurrency(summary.incoming_total, account.currency)" hint="إجمالي الحركات الداخلة باستثناء الرصيد الافتتاحي." tone="sky">
                <template #icon><CreditCard class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="إجمالي الخارج" :value="formatCurrency(summary.outgoing_total, account.currency)" hint="إجمالي الحركات الخارجة على الحساب." tone="rose">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المتبقي على المطالبات" :value="formatCurrency(summary.outstanding_total, account.currency)" hint="إجمالي المتبقي المفتوح على المطالبات المرتبطة بالحساب." tone="amber">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.05fr,0.95fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">البيانات الأساسية</h2>
                        <p class="mt-2 text-sm text-slate-600">هذا الحساب يستخدم كقناة تحصيل مع دفتر حركة تفصيلي ومراجع للمطالبات والإيصالات.</p>
                    </div>
                    <StatusBadge :label="account.status_label" :tone="toneByStatus[account.status] || 'slate'" />
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">نوع الحساب</p>
                        <p class="mt-2 font-bold text-slate-900">{{ account.account_type_label }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">اسم المستفيد</p>
                        <p class="mt-2 font-bold text-slate-900">{{ account.beneficiary_name }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العملة</p>
                        <p class="mt-2 font-bold text-slate-900">{{ account.currency_label }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الرصيد الافتتاحي</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatCurrency(account.opening_balance, account.currency) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">رقم الحساب</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ account.account_number || 'غير متوفر' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">IBAN</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ account.iban || 'غير متوفر' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4 md:col-span-2">
                        <p class="text-sm font-semibold text-slate-600">البنك / الجهة</p>
                        <p class="mt-2 font-bold text-slate-900">{{ account.bank_name || 'غير متوفر' }}</p>
                    </div>
                </div>

                <div v-if="account.notes" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">ملاحظات</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ account.notes }}</p>
                </div>
            </section>

            <aside class="app-surface p-6">
                <h2 class="text-xl font-black text-slate-900">مؤشرات الحساب</h2>
                <div class="mt-5 space-y-3 text-sm text-slate-700">
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>عدد الحركات</span>
                        <span class="font-bold">{{ summary.transactions_count }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>عدد المطالبات المرتبطة</span>
                        <span class="font-bold">{{ summary.claims_count }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>عدد الإيصالات</span>
                        <span class="font-bold">{{ summary.receipts_count }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>إجمالي المحصل عبر الحساب</span>
                        <span class="font-bold">{{ formatCurrency(summary.collected_total, account.currency) }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-900 px-4 py-4 text-white">
                        <span>الرصيد الحالي</span>
                        <span class="text-lg font-black">{{ formatCurrency(account.current_balance, account.currency) }}</span>
                    </div>
                </div>
            </aside>
        </div>

        <section class="app-surface p-6">
            <div class="grid gap-4 md:grid-cols-6">
                <input v-model="filters.search" type="text" class="app-input md:col-span-2" placeholder="ابحث داخل الحركات أو المطالبات أو الإيصالات" @keyup.enter="applyFilters" />
                <select v-model="filters.client_id" class="app-input" @change="applyFilters">
                    <option value="">كل العملاء</option>
                    <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option>
                </select>
                <select v-model="filters.project_id" class="app-input" @change="applyFilters">
                    <option value="">كل المشاريع</option>
                    <option v-for="project in projects" :key="project.id" :value="project.id">{{ project.name }}</option>
                </select>
                <select v-model="filters.transaction_type" class="app-input" @change="applyFilters">
                    <option value="">كل أنواع الحركة</option>
                    <option v-for="type in transactionTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
                <select v-model="filters.claim_status" class="app-input" @change="applyFilters">
                    <option value="">كل حالات المطالبات</option>
                    <option v-for="status in claimStatuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
                <input v-model="filters.from_date" type="date" class="app-input" @change="applyFilters" />
                <input v-model="filters.to_date" type="date" class="app-input" @change="applyFilters" />
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">حركات الحساب</h2>
            </div>

            <div v-if="transactions.length" class="app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">التاريخ</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">النوع</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الاتجاه</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المبلغ</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الرصيد قبل/بعد</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المرجع</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المستخدم</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="transaction in transactions" :key="transaction.id">
                            <td class="px-6 py-5 text-sm text-slate-700">{{ formatDate(transaction.transaction_date) }}</td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ transaction.transaction_type_label }}</td>
                            <td class="px-6 py-5">
                                <StatusBadge :label="transaction.direction_label" :tone="directionTone[transaction.direction] || 'slate'" />
                            </td>
                            <td class="px-6 py-5 text-sm font-semibold text-slate-900">{{ formatCurrency(transaction.amount, account.currency) }}</td>
                            <td class="px-6 py-5 text-sm text-slate-700">
                                <p>{{ formatCurrency(transaction.balance_before, account.currency) }}</p>
                                <p class="mt-1">{{ formatCurrency(transaction.balance_after, account.currency) }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-700">
                                <p v-if="transaction.client_name">{{ transaction.client_name }}</p>
                                <p v-if="transaction.project_name" class="mt-1">{{ transaction.project_name }}</p>
                                <p v-if="transaction.claim_number" class="mt-1" dir="ltr">{{ transaction.claim_number }}</p>
                                <p v-if="transaction.receipt_number" class="mt-1" dir="ltr">{{ transaction.receipt_number }}</p>
                                <p v-if="transaction.description" class="mt-1 text-xs text-slate-500">{{ transaction.description }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ transaction.user_name || 'غير محدد' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState v-else title="لا توجد حركات مطابقة" description="لا توجد حركات حساب ضمن الفلاتر الحالية." />
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="app-surface overflow-hidden">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h2 class="text-lg font-bold text-slate-900">المطالبات المرتبطة</h2>
                </div>
                <div v-if="claims.length" class="app-table-scroll">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المطالبة</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">العميل / المشروع</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الإجمالي</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المحصل / المتبقي</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الحالة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            <tr v-for="claim in claims" :key="claim.id">
                                <td class="px-6 py-5">
                                    <Link :href="claim.show_url" class="font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ claim.claim_number }}</Link>
                                    <p class="mt-2 text-sm text-slate-600">{{ claim.title }}</p>
                                </td>
                                <td class="px-6 py-5 text-sm text-slate-700">
                                    <p>{{ claim.client_name }}</p>
                                    <p class="mt-1">{{ claim.project_name || 'بدون مشروع' }}</p>
                                </td>
                                <td class="px-6 py-5 text-sm font-semibold text-slate-900">{{ formatCurrency(claim.total, account.currency) }}</td>
                                <td class="px-6 py-5 text-sm text-slate-700">
                                    <p>{{ formatCurrency(claim.paid_amount, account.currency) }}</p>
                                    <p class="mt-1">{{ formatCurrency(claim.remaining_amount, account.currency) }}</p>
                                </td>
                                <td class="px-6 py-5">
                                    <StatusBadge :label="claim.status_label" :tone="claim.status === 'paid' ? 'emerald' : (claim.status === 'partially_paid' ? 'amber' : (claim.status === 'overdue' ? 'rose' : 'sky'))" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-else title="لا توجد مطالبات مرتبطة" description="لم يتم ربط مطالبات بهذا الحساب بعد." />
            </section>

            <section class="app-surface overflow-hidden">
                <div class="border-b border-slate-200 px-6 py-5">
                    <h2 class="text-lg font-bold text-slate-900">الإيصالات</h2>
                </div>
                <div v-if="receipts.length" class="app-table-scroll">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الإيصال</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">العميل / المشروع</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المطالبة</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">المبلغ</th>
                                <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الطريقة / المرجع</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            <tr v-for="receipt in receipts" :key="receipt.id">
                                <td class="px-6 py-5">
                                    <Link :href="receipt.show_url" class="font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ receipt.receipt_number }}</Link>
                                    <p class="mt-2 text-sm text-slate-600">{{ formatDate(receipt.receipt_date) }}</p>
                                </td>
                                <td class="px-6 py-5 text-sm text-slate-700">
                                    <p>{{ receipt.client_name }}</p>
                                    <p class="mt-1">{{ receipt.project_name || 'بدون مشروع' }}</p>
                                </td>
                                <td class="px-6 py-5 text-sm text-slate-700">
                                    <p v-if="receipt.claim_number" dir="ltr">{{ receipt.claim_number }}</p>
                                    <p v-else>غير مرتبط</p>
                                    <p v-if="receipt.invoice_number" class="mt-1 text-xs text-slate-500" dir="ltr">{{ receipt.invoice_number }}</p>
                                </td>
                                <td class="px-6 py-5 text-sm font-semibold text-slate-900">{{ formatCurrency(receipt.amount_received, account.currency) }}</td>
                                <td class="px-6 py-5 text-sm text-slate-700">
                                    <p>{{ receipt.payment_method_label }}</p>
                                    <p class="mt-1" dir="ltr">{{ receipt.reference_number || 'بدون مرجع' }}</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState v-else title="لا توجد إيصالات مرتبطة" description="لم يتم تسجيل إيصالات تحصيل على هذا الحساب بعد." />
            </section>
        </div>
    </div>
</template>

