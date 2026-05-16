<script setup>
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Printer, ReceiptText, WalletCards } from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    receipt: {
        type: Object,
        required: true,
    },
    company: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const isClientPortal = computed(() => page.props.auth?.user?.role === 'client');
const formatReceiptCurrency = (value) => formatCurrency(value, props.receipt.currency || 'EGP');
</script>

<template>
    <Head :title="receipt.receipt_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="إيصالات الاستلام" :title="receipt.receipt_number" description="عرض تفصيلي لإيصال الاستلام مع الحساب المستلم والمطالبة أو الفاتورة المرتبطة.">
            <template #actions>
                <Link v-if="canManage" :href="route('payment-receipts.edit', receipt.id)" class="app-button-secondary">تعديل الإيصال</Link>
                <a :href="receipt.print_url" target="_blank" class="app-button">
                    <Printer class="h-4 w-4" />
                    طباعة
                </a>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <StatCard label="المبلغ المستلم" :value="formatReceiptCurrency(receipt.amount_received)" hint="القيمة المسجلة داخل هذا الإيصال." tone="teal">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="طريقة الدفع" :value="receipt.payment_method_label" hint="الوسيلة المستخدمة لتحصيل قيمة الإيصال." tone="slate">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="تاريخ الإيصال" :value="formatDate(receipt.receipt_date)" hint="التاريخ الفعلي لإصدار إيصال الاستلام." tone="sky">
                <template #icon><Printer class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
            <section class="app-surface p-6 sm:p-8">
                <h2 class="text-xl font-black text-slate-900">بيانات الإيصال</h2>
                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">رقم الإيصال</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ receipt.receipt_number }}</p>
                    </div>
                    <div v-if="canManage" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">اسم المستلم</p>
                        <p class="mt-2 font-bold text-slate-900">{{ receipt.received_by || 'غير محدد' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الدفعة المرتبطة</p>
                        <p class="mt-2 font-bold text-slate-900">{{ receipt.payment.title }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ receipt.payment.stage_name || 'غير مرتبطة بمرحلة' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">مرجع التحويل</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ receipt.reference_number || 'غير محدد' }}</p>
                    </div>
                    <div v-if="receipt.claim" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">المطالبة المرتبطة</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ receipt.claim.claim_number }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ receipt.claim.status_label }}</p>
                    </div>
                    <div v-if="receipt.invoice" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الفاتورة المرتبطة</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ receipt.invoice.invoice_number }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ receipt.invoice.status_label }}</p>
                    </div>
                </div>

                <div v-if="isClientPortal" class="mt-6 rounded-3xl border border-sky-200 bg-sky-50 px-5 py-4 text-sm leading-7 text-sky-900">
                    هذه النسخة مخصصة للعميل، لذلك لا تعرض أسماء المستخدمين الداخلية أو الملاحظات التشغيلية الخاصة بفريق التحصيل.
                </div>

                <div v-if="receipt.company_account" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-600">الحساب المستلم</p>
                            <p class="mt-2 text-lg font-black text-slate-900">{{ receipt.company_account.name }}</p>
                            <p class="mt-2 text-sm text-slate-600">
                                {{ receipt.company_account.account_type_label }} - {{ receipt.company_account.currency_label }} - {{ receipt.company_account.beneficiary_name }}
                            </p>
                        </div>
                        <div class="text-sm text-slate-600">
                            <p v-if="receipt.company_account.bank_name">الجهة: {{ receipt.company_account.bank_name }}</p>
                            <p v-if="receipt.company_account.account_number" dir="ltr">رقم الحساب: {{ receipt.company_account.account_number }}</p>
                            <p v-if="receipt.company_account.iban" dir="ltr">IBAN: {{ receipt.company_account.iban }}</p>
                        </div>
                    </div>
                </div>

                <div v-if="receipt.notes" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">ملاحظات</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700">{{ receipt.notes }}</p>
                </div>
            </section>

            <aside class="space-y-6">
                <section class="app-surface p-6">
                    <h2 class="text-xl font-black text-slate-900">بيانات العميل</h2>
                    <div class="mt-4 space-y-3 text-sm text-slate-700">
                        <p><span class="font-semibold">الاسم:</span> {{ receipt.client.name }}</p>
                        <p><span class="font-semibold">الشركة:</span> {{ receipt.client.company_name || 'غير متوفرة' }}</p>
                        <p><span class="font-semibold">الهاتف:</span> <span dir="ltr">{{ receipt.client.phone || 'غير متوفر' }}</span></p>
                        <p><span class="font-semibold">البريد:</span> <span dir="ltr">{{ receipt.client.email || 'غير متوفر' }}</span></p>
                    </div>
                </section>

                <section class="app-surface p-6">
                    <h2 class="text-xl font-black text-slate-900">بيانات الجهة المصدرة</h2>
                    <div class="mt-4 space-y-3 text-sm text-slate-700">
                        <p><span class="font-semibold">الاسم:</span> {{ company.name }}</p>
                        <p><span class="font-semibold">النشاط:</span> {{ company.tagline }}</p>
                        <p><span class="font-semibold">الهاتف:</span> <span dir="ltr">{{ company.phone }}</span></p>
                        <p><span class="font-semibold">البريد:</span> <span dir="ltr">{{ company.email }}</span></p>
                        <p><span class="font-semibold">العنوان:</span> {{ company.address }}</p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</template>
