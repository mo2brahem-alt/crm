<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { FileSpreadsheet, Printer, ReceiptText, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    invoice: Object,
    company: Object,
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const formatInvoiceCurrency = (value) => formatCurrency(value, props.invoice.currency || 'EGP');

const statusTone = {
    draft: 'slate',
    issued: 'sky',
    partially_paid: 'amber',
    paid: 'emerald',
    overdue: 'rose',
    cancelled: 'slate',
};
</script>

<template>
    <Head :title="invoice.invoice_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="الفواتير" :title="invoice.invoice_number" description="عرض تفصيلي للفاتورة مع بيانات السداد والحساب المستهدف للتحصيل.">
            <template #actions>
                <Link v-if="canManage" :href="route('invoices.edit', invoice.id)" class="app-button-secondary">تعديل</Link>
                <a :href="invoice.print_url" target="_blank" class="app-button">
                    <Printer class="h-4 w-4" />
                    طباعة
                </a>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-3">
            <StatCard label="إجمالي الفاتورة" :value="formatInvoiceCurrency(invoice.total)" hint="إجمالي الفاتورة بعد الخصم والضريبة." tone="slate">
                <template #icon><FileSpreadsheet class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المدفوع" :value="formatInvoiceCurrency(invoice.paid_amount)" hint="إجمالي المبلغ المسدد على الفاتورة." tone="teal">
                <template #icon><Wallet class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المتبقي" :value="formatInvoiceCurrency(invoice.due_amount)" hint="المبلغ المتبقي على الفاتورة." tone="amber">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">{{ invoice.title }}</h2>
                        <p class="mt-2 text-sm text-slate-600">الفاتورة مرتبطة بالعميل وقد ترتبط بعرض سعر أو عقد أو دفعة عقد أو مشروع أو طلب تغيير.</p>
                    </div>
                    <StatusBadge :label="invoice.status_label" :tone="statusTone[invoice.status] || 'slate'" />
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العميل</p>
                        <p class="mt-2 font-bold text-slate-900">{{ invoice.client.name }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">المشروع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ invoice.project.name || 'بدون مشروع' }}</p>
                    </div>
                    <div v-if="invoice.quotation" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">عرض السعر</p>
                        <Link :href="invoice.quotation.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ invoice.quotation.quotation_number }}</Link>
                        <p class="mt-2 text-sm text-slate-500">{{ invoice.quotation.title }}</p>
                    </div>
                    <div v-if="invoice.contract" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العقد</p>
                        <Link :href="invoice.contract.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ invoice.contract.contract_number }}</Link>
                        <p class="mt-2 text-sm text-slate-500">{{ invoice.contract.status_label }}</p>
                    </div>
                    <div v-if="invoice.contract_payment_schedule" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">دفعة العقد</p>
                        <p class="mt-2 font-bold text-slate-900">{{ invoice.contract_payment_schedule.title }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ invoice.contract_payment_schedule.payment_type_label }} • {{ formatDate(invoice.contract_payment_schedule.due_date) }}</p>
                    </div>
                    <div v-if="invoice.change_request" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">طلب التغيير</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ invoice.change_request.cr_number }}</p>
                        <Link :href="invoice.change_request.show_url" class="mt-2 inline-flex text-sm font-semibold text-slate-700 underline-offset-4 hover:underline">{{ invoice.change_request.title }}</Link>
                    </div>
                    <div v-if="invoice.parent_invoice" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الفاتورة الأصلية</p>
                        <Link :href="invoice.parent_invoice.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ invoice.parent_invoice.invoice_number }}</Link>
                    </div>
                </div>

                <div v-if="invoice.company_account" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-600">بيانات حساب التحويل</p>
                            <p class="mt-2 text-lg font-black text-slate-900">{{ invoice.company_account.name }}</p>
                            <p class="mt-2 text-sm text-slate-600">
                                {{ invoice.company_account.account_type_label }} - {{ invoice.company_account.currency_label }} - {{ invoice.company_account.beneficiary_name }}
                            </p>
                        </div>
                        <div class="text-sm text-slate-600">
                            <p v-if="invoice.company_account.bank_name">الجهة: {{ invoice.company_account.bank_name }}</p>
                            <p v-if="invoice.company_account.account_number" dir="ltr">رقم الحساب: {{ invoice.company_account.account_number }}</p>
                            <p v-if="invoice.company_account.iban" dir="ltr">IBAN: {{ invoice.company_account.iban }}</p>
                        </div>
                    </div>
                    <p v-if="invoice.company_account.notes" class="mt-3 text-sm leading-7 text-slate-600 whitespace-pre-line">{{ invoice.company_account.notes }}</p>
                </div>

                <div v-if="invoice.notes" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">ملاحظات</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ invoice.notes }}</p>
                </div>
            </section>

            <aside class="app-surface p-6">
                <h2 class="text-xl font-black text-slate-900">ملخص القيم</h2>
                <div class="mt-5 space-y-3 text-sm text-slate-700">
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>المجموع الفرعي</span>
                        <span class="font-bold">{{ formatInvoiceCurrency(invoice.subtotal) }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>الخصم</span>
                        <span class="font-bold">{{ formatInvoiceCurrency(invoice.discount) }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>الضريبة</span>
                        <span class="font-bold">{{ formatInvoiceCurrency(invoice.tax) }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                        <span>المدفوع</span>
                        <span class="font-bold">{{ formatInvoiceCurrency(invoice.paid_amount) }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-slate-900 px-4 py-4 text-white">
                        <span>المتبقي</span>
                        <span class="text-lg font-black">{{ formatInvoiceCurrency(invoice.due_amount) }}</span>
                    </div>
                </div>
            </aside>
        </div>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">بنود الفاتورة</h2>
            </div>
            <div class="app-table-scroll">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">البند</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الكمية</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">سعر الوحدة</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold tracking-[0.18em] text-slate-500">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <tr v-for="item in invoice.items" :key="item.id">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900">{{ item.item_name }}</p>
                                <p v-if="item.description" class="mt-2 text-sm text-slate-600">{{ item.description }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ item.quantity }}</td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ formatInvoiceCurrency(item.unit_price) }}</td>
                            <td class="px-6 py-5 text-sm font-semibold text-slate-900">{{ formatInvoiceCurrency(item.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
