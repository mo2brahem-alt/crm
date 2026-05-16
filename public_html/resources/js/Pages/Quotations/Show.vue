<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import { formatCurrency, formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { FileDown, FileText, FileSignature, Printer, ShieldCheck } from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    quotation: Object,
    company: Object,
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const formatQuotationCurrency = (value) => formatCurrency(value, props.quotation.currency || 'EGP');

const statusTone = {
    draft: 'slate',
    sent: 'sky',
    accepted: 'emerald',
    rejected: 'rose',
    expired: 'amber',
};
</script>

<template>
    <Head :title="quotation.quotation_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="عروض الأسعار" :title="quotation.quotation_number" description="راجع البنود والإجماليات، ثم استخدم الأزرار أعلى الصفحة للطباعة أو التصدير أو إنشاء العقد عند القبول.">
            <template #actions>
                <Link v-if="canManage" :href="route('quotations.edit', quotation.id)" class="app-button-secondary">تعديل</Link>
                <Link v-if="canManage && quotation.can_create_contract" :href="quotation.create_contract_url" class="app-button">
                    <FileSignature class="h-4 w-4" />
                    إنشاء عقد
                </Link>
                <Link v-else-if="quotation.primary_contract" :href="quotation.primary_contract.show_url" class="app-button">
                    <FileSignature class="h-4 w-4" />
                    عرض العقد الأساسي
                </Link>
                <a :href="quotation.print_url" target="_blank" class="app-button-secondary">
                    <Printer class="h-4 w-4" />
                    طباعة
                </a>
                <a :href="quotation.export_word_url" class="app-button">
                    <FileDown class="h-4 w-4" />
                    تصدير Word
                </a>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-3">
            <StatCard label="الإجمالي" :value="formatQuotationCurrency(quotation.total)" hint="إجمالي عرض السعر بعد الخصم والضريبة." tone="teal">
                <template #icon><FileText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="تاريخ الإصدار" :value="formatDate(quotation.issue_date)" hint="التاريخ الرسمي لإصدار المستند." tone="slate">
                <template #icon><ShieldCheck class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="تاريخ الصلاحية" :value="formatDate(quotation.valid_until)" hint="نهاية صلاحية العرض الحالي." tone="amber">
                <template #icon><Printer class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.1fr,0.9fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-black text-slate-900">{{ quotation.title }}</h2>
                        <p class="mt-2 text-sm text-slate-600">لتتمكن من إنشاء عقد، تأكد من أن حالة العرض "مقبول" ثم استخدم زر "إنشاء عقد" أعلى الصفحة.</p>
                    </div>
                    <StatusBadge :label="quotation.status_label" :tone="statusTone[quotation.status] || 'slate'" />
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العميل</p>
                        <p class="mt-2 font-bold text-slate-900">{{ quotation.client.name }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">المشروع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ quotation.project.name || 'بدون مشروع مرتبط' }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ quotation.currency_label }}</p>
                    </div>
                    <div v-if="quotation.change_request" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">طلب التغيير</p>
                        <p class="mt-2 font-bold text-slate-900" dir="ltr">{{ quotation.change_request.cr_number }}</p>
                        <Link :href="quotation.change_request.show_url" class="mt-2 inline-flex text-sm font-semibold text-slate-700 underline-offset-4 hover:underline">{{ quotation.change_request.title }}</Link>
                    </div>
                    <div v-if="quotation.parent_quotation" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">العرض الأصلي</p>
                        <Link :href="quotation.parent_quotation.show_url" class="mt-2 inline-flex font-bold text-slate-900 underline-offset-4 hover:underline" dir="ltr">{{ quotation.parent_quotation.quotation_number }}</Link>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">مدة التنفيذ</p>
                        <p class="mt-2 font-bold text-slate-900">{{ quotation.execution_period || 'غير محددة' }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">شروط الدفع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ quotation.payment_terms || 'غير محددة' }}</p>
                    </div>
                </div>

                <div v-if="quotation.description" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">الوصف</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ quotation.description }}</p>
                </div>

                <div v-if="quotation.notes" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">ملاحظات</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700">{{ quotation.notes }}</p>
                </div>

                <div v-if="quotation.terms" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">الشروط والأحكام</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ quotation.terms }}</p>
                </div>
            </section>

            <aside class="space-y-6">
                <section class="app-surface p-6">
                    <h2 class="text-xl font-black text-slate-900">ملخص القيم</h2>
                    <div class="mt-5 space-y-3 text-sm text-slate-700">
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>المجموع الفرعي</span>
                            <span class="font-bold">{{ formatQuotationCurrency(quotation.subtotal) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>الخصم</span>
                            <span class="font-bold">{{ formatQuotationCurrency(quotation.discount) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>الضريبة</span>
                            <span class="font-bold">{{ formatQuotationCurrency(quotation.tax) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-900 px-4 py-4 text-white">
                            <span>الإجمالي</span>
                            <span class="text-lg font-black">{{ formatQuotationCurrency(quotation.total) }}</span>
                        </div>
                    </div>
                </section>

                <section class="app-surface p-6">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-lg font-bold text-slate-900">العقود المشتقة</h2>
                        <Link v-if="canManage && quotation.can_create_contract" :href="quotation.create_contract_url" class="app-button-secondary">إنشاء عقد</Link>
                        <Link v-else-if="quotation.primary_contract" :href="quotation.primary_contract.show_url" class="app-button-secondary">عرض العقد الأساسي</Link>
                    </div>

                    <div v-if="!quotation.can_create_contract && !quotation.primary_contract" class="mt-4 rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-7 text-amber-900">
                        <p class="font-bold">لا يمكن إنشاء عقد من هذا العرض حاليًا.</p>
                        <p class="mt-2">
                            السبب:
                            {{
                                quotation.status === 'accepted'
                                    ? 'لا يوجد سبب ظاهر، لكن تحقق من تحديث الصفحة أو الصلاحيات.'
                                    : `يجب أولًا تغيير حالة عرض السعر إلى "مقبول"، والحالة الحالية هي "${quotation.status_label}".`
                            }}
                        </p>
                    </div>

                    <div v-if="quotation.contracts.length" class="mt-4 space-y-3">
                        <article v-for="contract in quotation.contracts" :key="contract.id" class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                            <p class="font-bold text-slate-900" dir="ltr">{{ contract.contract_number }}</p>
                            <p class="mt-2 text-sm text-slate-700">{{ contract.title }}</p>
                            <p class="mt-2 text-sm text-slate-500">{{ contract.status_label }} • {{ contract.project_name || 'بدون مشروع بعد' }}</p>
                            <Link :href="contract.show_url" class="mt-3 inline-flex text-sm font-semibold text-slate-800 underline-offset-4 hover:underline">عرض العقد</Link>
                        </article>
                    </div>

                    <div v-else class="mt-4">
                        <EmptyState title="لا توجد عقود بعد" description="بعد قبول عرض السعر سيظهر زر إنشاء العقد هنا." />
                    </div>
                </section>
            </aside>
        </div>

        <section class="app-surface overflow-hidden">
            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="text-lg font-bold text-slate-900">بنود عرض السعر</h2>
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
                        <tr v-for="item in quotation.items" :key="item.id">
                            <td class="px-6 py-5">
                                <p class="font-bold text-slate-900">{{ item.item_name }}</p>
                                <p v-if="item.description" class="mt-2 text-sm text-slate-600">{{ item.description }}</p>
                            </td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ item.quantity }}</td>
                            <td class="px-6 py-5 text-sm text-slate-700">{{ formatQuotationCurrency(item.unit_price) }}</td>
                            <td class="px-6 py-5 text-sm font-semibold text-slate-900">{{ formatQuotationCurrency(item.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>

