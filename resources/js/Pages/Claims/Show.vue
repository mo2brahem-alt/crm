<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { BadgeDollarSign, CreditCard, Printer, ReceiptText, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    claim: Object,
    company: Object,
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const currency = computed(() => props.claim.currency || 'EGP');

const statusTone = {
    draft: 'slate',
    due: 'sky',
    invoiced: 'indigo',
    partially_paid: 'amber',
    paid: 'emerald',
    overdue: 'rose',
    cancelled: 'slate',
};

const destroyClaim = () => {
    if (!window.confirm(`هل تريد حذف المطالبة ${props.claim.claim_number}؟`)) {
        return;
    }

    router.delete(route('claims.destroy', props.claim.id));
};

const issueInvoice = () => {
    if (!props.claim.issue_invoice_url || !window.confirm('هل تريد إصدار فاتورة مرتبطة بهذه المطالبة؟')) {
        return;
    }

    router.post(props.claim.issue_invoice_url);
};
</script>

<template>
    <Head :title="claim.claim_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="المطالبات" :title="claim.claim_number" description="عرض تفصيلي للمطالبة مع مرجعها المالي وحساب التحصيل المختار وحالة التحصيل الفعلي.">
            <template #actions>
                <Link v-if="canManage" :href="route('claims.edit', claim.id)" class="app-button-secondary">تعديل</Link>
                <button v-if="canManage && claim.issue_invoice_url" type="button" class="app-button-secondary" @click="issueInvoice">
                    إصدار فاتورة
                </button>
                <button
                    v-if="canManage"
                    type="button"
                    class="rounded-2xl border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50"
                    @click="destroyClaim"
                >
                    حذف
                </button>
                <a :href="claim.print_url" target="_blank" class="app-button">
                    <Printer class="h-4 w-4" />
                    طباعة
                </a>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-3">
            <StatCard label="إجمالي المطالبة" :value="formatCurrency(claim.total, currency)" hint="إجمالي المطالبة بعد الخصم والضريبة." tone="slate">
                <template #icon><BadgeDollarSign class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المحصل الفعلي" :value="formatCurrency(claim.paid_amount, currency)" hint="المبلغ المحصل فعليًا عبر دفعات المشروع أو الفاتورة المرتبطة." tone="teal">
                <template #icon><Wallet class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="المتبقي" :value="formatCurrency(claim.remaining_amount, currency)" hint="المتبقي المفتوح على المطالبة حتى الآن." tone="amber">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">{{ claim.title }}</h2>
                        <p class="mt-2 text-sm text-slate-600">المطالبة مرتبطة بالعميل وقد ترتبط بعرض سعر أو عقد أو دفعة عقد أو مشروع أو طلب تغيير.</p>
                    </div>
                    <StatusBadge :label="claim.status_label" :tone="statusTone[claim.status] || 'slate'" />
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العميل</p>
                        <p class="mt-2 font-bold text-slate-900">{{ claim.client.name }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">المشروع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ claim.project.name || 'بدون مشروع' }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ claim.project.status_label || 'غير محدد' }}</p>
                    </div>
                    <div v-if="claim.quotation" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">عرض السعر</p>
                        <Link :href="claim.quotation.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ claim.quotation.quotation_number }}</Link>
                        <p class="mt-2 text-sm text-slate-500">{{ claim.quotation.title }}</p>
                    </div>
                    <div v-if="claim.contract" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العقد</p>
                        <Link :href="claim.contract.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ claim.contract.contract_number }}</Link>
                        <p class="mt-2 text-sm text-slate-500">{{ claim.contract.status_label }}</p>
                    </div>
                    <div v-if="claim.contract_payment_schedule" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">دفعة العقد</p>
                        <p class="mt-2 font-bold text-slate-900">{{ claim.contract_payment_schedule.title }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ claim.contract_payment_schedule.payment_type_label }} • {{ formatDate(claim.contract_payment_schedule.due_date) }}</p>
                    </div>
                    <div v-if="claim.change_request" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">طلب التغيير</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ claim.change_request.cr_number }}</p>
                        <Link :href="claim.change_request.show_url" class="mt-2 inline-flex text-sm font-semibold text-slate-700 underline-offset-4 hover:underline">{{ claim.change_request.title }}</Link>
                    </div>
                    <div v-if="claim.parent_claim" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">المطالبة الأصلية</p>
                        <Link :href="claim.parent_claim.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ claim.parent_claim.claim_number }}</Link>
                    </div>
                </div>

                <div v-if="claim.company_account" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-600">حساب الشركة للتحصيل</p>
                            <p class="mt-2 text-lg font-black text-slate-900">{{ claim.company_account.name }}</p>
                            <p class="mt-2 text-sm text-slate-600">
                                {{ claim.company_account.account_type_label }} - {{ claim.company_account.currency_label }} - {{ claim.company_account.beneficiary_name }}
                            </p>
                        </div>
                        <div class="text-sm text-slate-600">
                            <p v-if="claim.company_account.bank_name">الجهة: {{ claim.company_account.bank_name }}</p>
                            <p v-if="claim.company_account.account_number" dir="ltr">رقم الحساب: {{ claim.company_account.account_number }}</p>
                            <p v-if="claim.company_account.iban" dir="ltr">IBAN: {{ claim.company_account.iban }}</p>
                        </div>
                    </div>
                    <p v-if="claim.company_account.notes" class="mt-3 text-sm leading-7 text-slate-600 whitespace-pre-line">{{ claim.company_account.notes }}</p>
                </div>

                <div v-if="claim.notes" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">ملاحظات</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ claim.notes }}</p>
                </div>
            </section>

            <aside class="space-y-6">
                <section class="app-surface p-6">
                    <h2 class="text-xl font-black text-slate-900">ملخص السداد</h2>
                    <div class="mt-5 space-y-3 text-sm text-slate-700">
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>المجموع الفرعي</span>
                            <span class="font-bold">{{ formatCurrency(claim.subtotal, currency) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>الخصم</span>
                            <span class="font-bold">{{ formatCurrency(claim.discount, currency) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>الضريبة</span>
                            <span class="font-bold">{{ formatCurrency(claim.tax, currency) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>المحصل الفعلي</span>
                            <span class="font-bold">{{ formatCurrency(claim.paid_amount, currency) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-900 px-4 py-4 text-white">
                            <span>المتبقي</span>
                            <span class="text-lg font-black">{{ formatCurrency(claim.remaining_amount, currency) }}</span>
                        </div>
                    </div>
                </section>

                <section class="app-surface p-6">
                    <h2 class="text-xl font-black text-slate-900">مؤشرات التحصيل</h2>
                    <div class="mt-4 space-y-3 text-sm text-slate-700">
                        <p><span class="font-semibold">تاريخ الإصدار:</span> {{ formatDate(claim.issue_date) }}</p>
                        <p><span class="font-semibold">تاريخ الاستحقاق:</span> {{ formatDate(claim.due_date) }}</p>
                        <p><span class="font-semibold">مصدر التسوية:</span> {{ claim.settlement_source === 'project_payments' ? 'دفعات المشروع والتحصيلات' : (claim.settlement_source === 'invoice' ? 'الفاتورة المرتبطة' : 'المطالبة') }}</p>
                        <p><span class="font-semibold">عدد الدفعات المرتبطة:</span> {{ claim.linked_payments_count }}</p>
                        <p><span class="font-semibold">عدد الإيصالات:</span> {{ claim.linked_receipts_count }}</p>
                    </div>
                </section>
            </aside>
        </div>

        <section v-if="claim.invoices?.length" class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">الفواتير المرتبطة</h2>
            </div>
            <div class="divide-y divide-slate-200">
                <div v-for="invoice in claim.invoices" :key="invoice.id" class="flex flex-wrap items-center justify-between gap-4 px-6 py-5">
                    <div>
                        <Link :href="invoice.show_url" class="font-bold text-slate-950 underline-offset-4 hover:underline" dir="ltr">
                            {{ invoice.invoice_number }}
                        </Link>
                        <p class="mt-2 text-sm text-slate-600">{{ invoice.title }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <StatusBadge :label="invoice.status_label" :tone="statusTone[invoice.status] || 'slate'" />
                        <span class="text-sm font-semibold text-emerald-700">{{ formatCurrency(invoice.paid_amount, currency) }}</span>
                        <span class="text-sm font-semibold text-amber-700">{{ formatCurrency(invoice.due_amount, currency) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">بنود المطالبة</h2>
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
                        <tr v-for="item in claim.items" :key="item.id">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900">{{ item.item_name }}</p>
                                <p v-if="item.description" class="mt-2 text-sm text-slate-600">{{ item.description }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ item.quantity }}</td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ formatCurrency(item.unit_price, currency) }}</td>
                            <td class="px-6 py-5 text-sm font-semibold text-slate-900">{{ formatCurrency(item.total, currency) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
