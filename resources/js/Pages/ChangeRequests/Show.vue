<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import AppShell from '@/Layouts/AppShell.vue';
import ChangeRequestConversation from '@/Pages/ChangeRequests/Partials/ChangeRequestConversation.vue';
import { formatCurrency, formatDate, formatFileSize } from '@/lib/formatters';
import { route } from '@/lib/route';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { FileText, Printer, ReceiptText, TrendingUp, WalletCards } from 'lucide-vue-next';
import { computed } from 'vue';

defineOptions({
    layout: AppShell,
});

const props = defineProps({
    changeRequest: Object,
    company: Object,
});

const page = usePage();
const canManage = computed(() => page.props.auth?.user?.role !== 'client');
const isClientPortal = computed(() => page.props.auth?.user?.role === 'client');
const currency = computed(() => props.changeRequest.project.currency || 'EGP');
const canApprove = computed(() => canManage.value && ['draft', 'new', 'under_review', 'awaiting_pricing', 'priced', 'sent'].includes(props.changeRequest.status));
const canStartWork = computed(() => canManage.value && ['approved'].includes(props.changeRequest.status));
const canComplete = computed(() => canManage.value && ['in_progress'].includes(props.changeRequest.status));

const statusTone = {
    draft: 'slate',
    new: 'sky',
    under_review: 'amber',
    awaiting_pricing: 'amber',
    priced: 'sky',
    sent: 'sky',
    approved: 'emerald',
    rejected: 'rose',
    in_progress: 'teal',
    completed: 'emerald',
    invoiced: 'teal',
    closed: 'slate',
    cancelled: 'rose',
};

const contextTone = {
    during_execution: 'teal',
    after_delivery: 'amber',
    after_closure: 'rose',
};

const deleteChangeRequest = () => {
    if (!window.confirm(`هل تريد حذف طلب التغيير ${props.changeRequest.cr_number}؟`)) {
        return;
    }

    router.delete(route('change-requests.destroy', props.changeRequest.id));
};

const deleteAttachment = (attachment) => {
    if (!window.confirm(`هل تريد حذف المرفق ${attachment.title}؟`)) {
        return;
    }

    router.delete(route('change-request-attachments.destroy', attachment.id), {
        preserveScroll: true,
    });
};

const approveChangeRequest = () => {
    if (!window.confirm(`هل تريد اعتماد طلب التغيير ${props.changeRequest.cr_number}؟`)) {
        return;
    }

    router.post(route('change-requests.approve', props.changeRequest.id), {}, {
        preserveScroll: true,
    });
};

const startChangeRequest = () => {
    if (!window.confirm(`هل تريد بدء التنفيذ على الطلب ${props.changeRequest.cr_number}؟`)) {
        return;
    }

    router.post(route('change-requests.start-work', props.changeRequest.id), {}, {
        preserveScroll: true,
    });
};

const completeChangeRequest = () => {
    if (!window.confirm(`هل تريد تعيين الطلب ${props.changeRequest.cr_number} كمكتمل؟`)) {
        return;
    }

    router.post(route('change-requests.complete', props.changeRequest.id), {}, {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="changeRequest.cr_number" />

    <div class="space-y-8">
        <PageHeader eyebrow="طلبات التغيير" :title="changeRequest.title" :description="`مرجع الطلب ${changeRequest.cr_number} مع ارتباطه بالمشروع الأصلي والمستندات المستقلة.`">
            <template #actions>
                <template v-if="canManage">
                    <button v-if="canApprove" type="button" class="app-button" @click="approveChangeRequest">اعتماد الطلب</button>
                    <button v-if="canStartWork" type="button" class="app-button" @click="startChangeRequest">بدء التنفيذ</button>
                    <button v-if="canComplete" type="button" class="app-button" @click="completeChangeRequest">تعيين كمكتمل</button>
                    <Link :href="route('change-requests.edit', changeRequest.id)" class="app-button-secondary">تعديل</Link>
                    <button type="button" class="rounded-2xl border border-rose-200 px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="deleteChangeRequest">حذف</button>
                </template>
                <Link :href="route('projects.show', changeRequest.project.id)" class="app-button-secondary">المشروع الأصلي</Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <StatCard label="قيمة الطلب" :value="formatCurrency(changeRequest.selling_price, currency)" hint="القيمة التجارية المعتمدة لطلب التغيير." tone="slate">
                <template #icon><WalletCards class="h-5 w-5" /></template>
            </StatCard>
            <StatCard label="نسبة الإنجاز" :value="`${changeRequest.progress_percentage}%`" hint="تتحدث هذه النسبة مع تقدم العمل الفعلي على الطلب." tone="sky">
                <template #icon><TrendingUp class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="canManage" label="التكلفة" :value="formatCurrency(changeRequest.cost, currency)" hint="التكلفة التنفيذية المقدرة أو الفعلية." tone="amber">
                <template #icon><FileText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="canManage" label="الربح" :value="formatCurrency(changeRequest.profit, currency)" hint="فرق السعر عن التكلفة." tone="teal">
                <template #icon><TrendingUp class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="canManage" label="نسبة الربح" :value="`${changeRequest.profit_percentage.toFixed(2)}%`" hint="محسوبة مع الحماية من القسمة على صفر." tone="slate">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-else label="حالة الطلب" :value="changeRequest.status_label" hint="الحالة الحالية لطلب التغيير." tone="teal">
                <template #icon><TrendingUp class="h-5 w-5" /></template>
            </StatCard>
            <StatCard v-if="isClientPortal" label="التسليم المتوقع" :value="formatDate(changeRequest.estimated_delivery_date)" hint="الموعد المستهدف لتسليم هذا الطلب بعد اعتماده." tone="sky">
                <template #icon><ReceiptText class="h-5 w-5" /></template>
            </StatCard>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1.05fr,0.95fr]">
            <section class="app-surface p-6 sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-500">رقم الطلب</p>
                        <h2 class="mt-2 text-2xl font-black text-slate-900" dir="ltr">{{ changeRequest.cr_number }}</h2>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <StatusBadge :label="changeRequest.status_label" :tone="statusTone[changeRequest.status] || 'slate'" />
                        <StatusBadge :label="changeRequest.execution_context_label" :tone="contextTone[changeRequest.execution_context] || 'slate'" />
                    </div>
                </div>

                <div class="mt-8 grid gap-5 md:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">المشروع الأصلي</p>
                        <p class="mt-2 font-bold text-slate-900">{{ changeRequest.project.name }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ changeRequest.project.client.name }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">حالة المشروع الحالية</p>
                        <p class="mt-2 font-bold text-slate-900">{{ changeRequest.project.status_label }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">حالة المشروع وقت الإنشاء</p>
                        <p class="mt-2 font-bold text-slate-900">{{ changeRequest.project_status_at_creation_label }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">الجهة الطالبة</p>
                        <p class="mt-2 font-bold text-slate-900">{{ changeRequest.requested_by_label }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">تاريخ الطلب</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(changeRequest.request_date) }}</p>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-semibold text-slate-600">التسليم المتوقع</p>
                        <p class="mt-2 font-bold text-slate-900">{{ formatDate(changeRequest.estimated_delivery_date) }}</p>
                    </div>
                </div>

                <div class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-slate-600">تقدم تنفيذ طلب التعديل</p>
                        <p class="text-sm font-black text-slate-900" dir="ltr">{{ changeRequest.progress_percentage }}%</p>
                    </div>
                    <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full bg-gradient-to-r from-teal-500 to-cyan-400 transition-all duration-500"
                            :style="{ width: `${changeRequest.progress_percentage}%` }"
                        />
                    </div>
                    <p class="mt-3 text-sm text-slate-500">
                        {{ isClientPortal ? 'تظهر هنا نسبة العمل المنجز على الطلب بعد المراجعة والاعتماد.' : 'هذه النسبة تظهر للعميل داخل البوابة وتُحدّث عند تقدم التنفيذ.' }}
                    </p>
                    <div v-if="canManage" class="mt-4 flex flex-wrap gap-2">
                        <Link :href="route('change-requests.edit', changeRequest.id)" class="app-button-secondary px-3 py-2">تحديث النسبة والحالة</Link>
                        <span class="rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600">
                            يتم إشعار العميل تلقائيًا عند الاعتماد أو تحديث الحالة أو نسبة الإنجاز.
                        </span>
                    </div>
                </div>

                <div v-if="changeRequest.project.is_closed_like" class="mt-6 rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm leading-7 text-amber-900">
                    المشروع الأصلي في حالة مغلقة أو مسلّمة حاليًا. هذا الطلب يعمل كمسار مستقل مرتبط بالمشروع دون إعادة فتحه تلقائيًا.
                </div>

                <div v-if="changeRequest.description" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">الوصف</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ changeRequest.description }}</p>
                </div>

                <div v-if="changeRequest.notes" class="mt-6 rounded-3xl border border-slate-200 bg-white px-5 py-4">
                    <p class="text-sm font-semibold text-slate-600">الملاحظات</p>
                    <p class="mt-3 text-sm leading-7 text-slate-700 whitespace-pre-line">{{ changeRequest.notes }}</p>
                </div>
            </section>

            <aside class="space-y-6">
                <section class="app-surface p-6">
                    <h2 class="text-xl font-black text-slate-900">الملخص المالي</h2>
                    <div class="mt-5 space-y-3 text-sm text-slate-700">
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>قيمة المشروع الأساسية</span>
                            <span class="font-bold">{{ formatCurrency(changeRequest.summary.base_project_value, currency) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>قيمة هذا الطلب</span>
                            <span class="font-bold">{{ formatCurrency(changeRequest.summary.this_change_request_value, currency) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3">
                            <span>CRs أخرى معتمدة</span>
                            <span class="font-bold">{{ formatCurrency(changeRequest.summary.other_approved_change_requests_total, currency) }}</span>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-slate-900 px-4 py-4 text-white">
                            <span>الإجمالي الكلي بعد التغييرات</span>
                            <span class="text-lg font-black">{{ formatCurrency(changeRequest.summary.grand_total, currency) }}</span>
                        </div>
                    </div>
                </section>

                <section class="app-surface p-6">
                    <h2 class="text-xl font-black text-slate-900">سجل الحالة</h2>
                    <div v-if="changeRequest.history.length" class="mt-5 space-y-3">
                        <div v-for="entry in changeRequest.history" :key="entry.label + entry.timestamp" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                            <p class="font-semibold text-slate-900">{{ entry.label }}</p>
                            <p class="mt-1 text-slate-500">{{ formatDate(entry.timestamp) }}</p>
                        </div>
                    </div>
                    <div v-else class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                        لا توجد تحديثات حالة مسجلة بعد.
                    </div>
                </section>
            </aside>
        </div>

        <ChangeRequestConversation
            :conversation="changeRequest.conversation"
            :can-manage="canManage"
            :is-client-portal="isClientPortal"
        />

        <section v-if="canManage" class="app-surface overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">المرفقات</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ changeRequest.attachments.length }} مرفق مرتبط بهذا الطلب.</p>
                </div>
                <Link v-if="canManage" :href="route('change-requests.edit', changeRequest.id)" class="app-button-secondary">إدارة المرفقات</Link>
            </div>

            <div v-if="changeRequest.attachments.length" class="grid gap-4 p-6 md:grid-cols-2 xl:grid-cols-3">
                <article v-for="attachment in changeRequest.attachments" :key="attachment.id" class="rounded-3xl border border-slate-200 bg-white p-4">
                    <div class="overflow-hidden rounded-2xl border border-slate-100 bg-slate-50">
                        <img v-if="attachment.is_image" :src="attachment.url" :alt="attachment.title" class="h-40 w-full object-cover" />
                        <div v-else class="flex h-40 items-center justify-center text-sm font-semibold text-slate-400">ملف مرفق</div>
                    </div>
                    <div class="mt-4">
                        <p class="font-bold text-slate-900">{{ attachment.title }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ attachment.file_name }}</p>
                        <p class="mt-3 text-sm text-slate-600">{{ attachment.category_label }} • {{ formatFileSize(attachment.file_size) }}</p>
                        <p class="mt-2 text-sm text-slate-600">رفع بواسطة: {{ attachment.uploaded_by || 'النظام' }}</p>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a :href="attachment.url" target="_blank" class="app-button-secondary px-3 py-2">عرض</a>
                        <button v-if="canManage" type="button" class="rounded-2xl border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50" @click="deleteAttachment(attachment)">حذف</button>
                    </div>
                </article>
            </div>

            <div v-else class="px-6 py-10">
                <EmptyState title="لا توجد مرفقات بعد" description="يمكنك إرفاق ملفات الطلب أو التسعير أو الاعتماد من صفحة التعديل." />
            </div>
        </section>

        <section class="app-surface overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 px-6 py-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">المستندات المرتبطة</h2>
                    <p class="mt-1 text-sm text-slate-600">لكل طلب تغيير مستنداته المستقلة مع الحفاظ على ارتباطه بالمشروع الأصلي.</p>
                </div>
                <div v-if="canManage" class="flex flex-wrap gap-2">
                    <Link :href="changeRequest.create_links.quotation" class="app-button-secondary">عرض سعر</Link>
                    <Link :href="changeRequest.create_links.claim" class="app-button-secondary">مطالبة</Link>
                    <Link :href="changeRequest.create_links.invoice" class="app-button" :class="{ 'pointer-events-none opacity-50': !changeRequest.can_issue_invoice }">فاتورة</Link>
                </div>
            </div>

            <div class="grid gap-6 p-6 xl:grid-cols-3">
                <section class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">عروض الأسعار</h3>
                        <span class="text-sm text-slate-500">{{ changeRequest.quotations.length }}</span>
                    </div>
                    <div v-if="changeRequest.quotations.length" class="space-y-3">
                        <article v-for="quotation in changeRequest.quotations" :key="quotation.id" class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
                            <p class="font-bold text-slate-900" dir="ltr">{{ quotation.number }}</p>
                            <p class="mt-2 text-sm text-slate-500">الإصدار: {{ formatDate(quotation.issue_date) }}</p>
                            <p class="mt-2 text-sm text-slate-600">الإجمالي: {{ formatCurrency(quotation.total, currency) }}</p>
                            <p v-if="quotation.parent_number" class="mt-2 text-sm text-slate-500">الأصل: {{ quotation.parent_number }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <StatusBadge :label="quotation.status_label" tone="slate" />
                                <Link :href="quotation.show_url" class="app-button-secondary px-3 py-2">عرض</Link>
                                <a :href="quotation.print_url" target="_blank" class="app-button-secondary px-3 py-2">
                                    <Printer class="h-4 w-4" />
                                    طباعة
                                </a>
                            </div>
                        </article>
                    </div>
                    <EmptyState v-else title="لا توجد عروض أسعار" description="أنشئ عرض سعر مستقل لهذا الطلب عند الحاجة." />
                </section>

                <section class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">المطالبات</h3>
                        <span class="text-sm text-slate-500">{{ changeRequest.claims.length }}</span>
                    </div>
                    <div v-if="changeRequest.claims.length" class="space-y-3">
                        <article v-for="claim in changeRequest.claims" :key="claim.id" class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
                            <p class="font-bold text-slate-900" dir="ltr">{{ claim.number }}</p>
                            <p class="mt-2 text-sm text-slate-500">الإصدار: {{ formatDate(claim.issue_date) }}</p>
                            <p class="mt-2 text-sm text-slate-600">الإجمالي: {{ formatCurrency(claim.total, currency) }}</p>
                            <p v-if="claim.parent_number" class="mt-2 text-sm text-slate-500">الأصل: {{ claim.parent_number }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <StatusBadge :label="claim.status_label" tone="slate" />
                                <Link :href="claim.show_url" class="app-button-secondary px-3 py-2">عرض</Link>
                                <a :href="claim.print_url" target="_blank" class="app-button-secondary px-3 py-2">
                                    <Printer class="h-4 w-4" />
                                    طباعة
                                </a>
                            </div>
                        </article>
                    </div>
                    <EmptyState v-else title="لا توجد مطالبات" description="يمكنك إنشاء مطالبة مستقلة أو تركها كمسودة قبل الاعتماد." />
                </section>

                <section class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">الفواتير</h3>
                        <span class="text-sm text-slate-500">{{ changeRequest.invoices.length }}</span>
                    </div>
                    <div v-if="changeRequest.invoices.length" class="space-y-3">
                        <article v-for="invoice in changeRequest.invoices" :key="invoice.id" class="rounded-3xl border border-slate-200 bg-slate-50 p-4">
                            <p class="font-bold text-slate-900" dir="ltr">{{ invoice.number }}</p>
                            <p class="mt-2 text-sm text-slate-500">الإصدار: {{ formatDate(invoice.issue_date) }}</p>
                            <p class="mt-2 text-sm text-slate-600">الإجمالي: {{ formatCurrency(invoice.total, currency) }}</p>
                            <p class="mt-2 text-sm text-slate-600">المدفوع: {{ formatCurrency(invoice.paid_amount, currency) }}</p>
                            <p v-if="invoice.parent_number" class="mt-2 text-sm text-slate-500">الأصل: {{ invoice.parent_number }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <StatusBadge :label="invoice.status_label" tone="slate" />
                                <Link :href="invoice.show_url" class="app-button-secondary px-3 py-2">عرض</Link>
                                <a :href="invoice.print_url" target="_blank" class="app-button-secondary px-3 py-2">
                                    <Printer class="h-4 w-4" />
                                    طباعة
                                </a>
                            </div>
                        </article>
                    </div>
                    <EmptyState v-else title="لا توجد فواتير" :description="changeRequest.can_issue_invoice ? 'يمكنك إنشاء فاتورة مستقلة لهذا الطلب.' : 'الفاتورة غير متاحة قبل اعتماد طلب التغيير.'" />
                </section>
            </div>
        </section>
    </div>
</template>
