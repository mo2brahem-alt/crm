<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import InputError from '@/Components/InputError.vue';
import { formatDate, formatFileSize } from '@/lib/formatters';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    conversation: {
        type: Object,
        required: true,
    },
    canManage: {
        type: Boolean,
        default: false,
    },
    isClientPortal: {
        type: Boolean,
        default: false,
    },
});

const form = useForm({
    message_type: props.conversation.reply_mode === 'client' ? 'client_reply' : (props.conversation.message_types?.[0]?.value ?? 'general'),
    body: '',
    attachments: [],
});

const composerTitle = computed(() => (props.isClientPortal ? 'الرد على الإدارة' : 'إرسال رد أو طلب استكمال'));
const composerDescription = computed(() => (
    props.isClientPortal
        ? 'اكتب ردك هنا وأرفق أي ملفات مطلوبة لاستكمال طلب التعديل.'
        : 'يمكنك الرد على العميل أو طلب متطلبات إضافية أو طلب مرفقات مرتبطة بالتنفيذ.'
));

const typeTone = {
    general: 'slate',
    requirements_request: 'amber',
    attachments_request: 'sky',
    client_reply: 'teal',
};

const setAttachments = (event) => {
    form.attachments = Array.from(event.target.files ?? []);
};

const submit = () => {
    form.post(props.conversation.store_url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('body', 'attachments');

            if (props.conversation.reply_mode === 'client') {
                form.message_type = 'client_reply';
            }
        },
    });
};
</script>

<template>
    <section class="app-surface overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-5">
            <h2 class="text-lg font-bold text-slate-900">المحادثة والمتطلبات</h2>
            <p class="mt-1 text-sm text-slate-600">من هنا تتم متابعة المتطلبات والمرفقات بين العميل والإدارة داخل نفس طلب التعديل.</p>
        </div>

        <div class="grid gap-6 p-6 xl:grid-cols-[1.1fr,0.9fr]">
            <div class="space-y-4">
                <div v-if="conversation.messages.length" class="space-y-4">
                    <article
                        v-for="message in conversation.messages"
                        :key="message.id"
                        class="rounded-3xl border p-5"
                        :class="message.is_from_client ? 'border-teal-200 bg-teal-50/70' : 'border-slate-200 bg-white'"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900">{{ message.sender_name }}</p>
                                <p class="mt-1 text-xs font-semibold text-slate-500">{{ message.sender_role_label }} • {{ formatDate(message.created_at, { hour: '2-digit', minute: '2-digit' }) }}</p>
                            </div>
                            <span
                                class="rounded-full px-3 py-1 text-xs font-bold"
                                :class="{
                                    'bg-slate-100 text-slate-700': (typeTone[message.message_type] || 'slate') === 'slate',
                                    'bg-amber-100 text-amber-800': typeTone[message.message_type] === 'amber',
                                    'bg-sky-100 text-sky-800': typeTone[message.message_type] === 'sky',
                                    'bg-teal-100 text-teal-800': typeTone[message.message_type] === 'teal',
                                }"
                            >
                                {{ message.message_type_label }}
                            </span>
                        </div>

                        <p class="mt-4 whitespace-pre-line text-sm leading-7 text-slate-700">{{ message.body }}</p>

                        <div v-if="message.attachments.length" class="mt-4 space-y-3">
                            <div
                                v-for="attachment in message.attachments"
                                :key="attachment.id"
                                class="rounded-2xl border border-slate-200 bg-white/90 px-4 py-3"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ attachment.title }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ attachment.file_name }} • {{ formatFileSize(attachment.file_size) }}</p>
                                    </div>
                                    <a :href="attachment.view_url" target="_blank" class="app-button-secondary px-3 py-2">
                                        {{ attachment.is_inline_previewable ? 'عرض' : 'فتح الملف' }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

                <EmptyState
                    v-else
                    title="لا توجد رسائل بعد"
                    description="عند إرسال أول رد أو طلب متطلبات ستظهر المحادثة هنا ليتمكن الطرفان من متابعتها بوضوح."
                />
            </div>

            <div class="rounded-3xl border border-slate-200 bg-slate-50 p-5">
                <h3 class="text-base font-black text-slate-900">{{ composerTitle }}</h3>
                <p class="mt-2 text-sm leading-7 text-slate-600">{{ composerDescription }}</p>

                <form class="mt-5 space-y-4" @submit.prevent="submit">
                    <div v-if="!isClientPortal">
                        <label class="app-label" for="message_type">نوع الرسالة</label>
                        <select id="message_type" v-model="form.message_type" class="app-input">
                            <option v-for="type in conversation.message_types" :key="type.value" :value="type.value">
                                {{ type.label }}
                            </option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.message_type" />
                    </div>

                    <div>
                        <label class="app-label" for="body">الرسالة</label>
                        <textarea
                            id="body"
                            v-model="form.body"
                            rows="6"
                            class="app-input resize-y"
                            :placeholder="isClientPortal ? 'اكتب ردك أو أضف التوضيحات المطلوبة من الإدارة...' : 'اكتب ما تحتاجه من العميل أو أرسل تحديثًا واضحًا حول الخطوة التالية...'"
                        />
                        <InputError class="mt-2" :message="form.errors.body" />
                    </div>

                    <div>
                        <label class="app-label" for="message_attachments">المرفقات</label>
                        <input
                            id="message_attachments"
                            type="file"
                            multiple
                            class="app-input file:ml-4 file:rounded-2xl file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white"
                            @change="setAttachments"
                        />
                        <p class="mt-2 text-xs leading-6 text-slate-500">
                            الامتدادات المسموحة: PDF, DOC, DOCX, XLS, XLSX, CSV, TXT, ZIP, JPG, PNG, WEBP. الحد الأقصى للملف الواحد 10MB.
                        </p>
                        <InputError class="mt-2" :message="form.errors.attachments" />
                        <InputError class="mt-2" :message="form.errors['attachments.0']" />
                    </div>

                    <div v-if="form.attachments.length" class="space-y-2">
                        <div v-for="file in form.attachments" :key="file.name + file.size" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                            <p class="font-semibold text-slate-900">{{ file.name }}</p>
                            <p class="mt-1 text-slate-500">{{ formatFileSize(file.size) }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="app-button" :disabled="form.processing">
                            {{ isClientPortal ? 'إرسال الرد' : 'إرسال الرسالة' }}
                        </button>
                        <span class="rounded-2xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-500">
                            {{ isClientPortal ? 'سيصل ردك للإدارة مع إشعار فوري.' : 'سيصل إشعار للعميل بمجرد إرسال الرسالة.' }}
                        </span>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>
