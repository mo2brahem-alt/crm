<script setup>
import { formatDate } from '@/lib/formatters';
import { route } from '@/lib/route';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    BadgeCheck,
    BellRing,
    Eye,
    FileSignature,
    FileText,
    GitBranchPlus,
    HandCoins,
    MessageSquareMore,
    ReceiptText,
    Rocket,
    ShieldCheck,
    WalletCards,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const page = usePage();

const dropdownRef = ref(null);
const isOpen = ref(false);
const isLoading = ref(false);
const isMarkingAll = ref(false);
const items = ref([]);
const unreadCount = ref(0);
const soundUrl = ref(null);
const lastUnreadCount = ref(0);
const hasBooted = ref(false);
const hasUserInteracted = ref(false);
const audioUnlocked = ref(false);
const audio = ref(null);
let pollingTimer = null;

const initialSummary = computed(() => page.props.auth?.notifications ?? {
    items: [],
    unread_count: 0,
    sound_url: null,
});

const iconMap = {
    'badge-check': BadgeCheck,
    'client-activity': Eye,
    contract: FileSignature,
    claim: HandCoins,
    default: BellRing,
    eye: Eye,
    'file-signature': FileSignature,
    'file-text': FileText,
    'git-branch-plus': GitBranchPlus,
    invoice: ReceiptText,
    'messages-square': MessageSquareMore,
    quotation: FileText,
    receipt: WalletCards,
    rocket: Rocket,
    'shield-check': ShieldCheck,
    study_file: ShieldCheck,
    'receipt-text': ReceiptText,
    'wallet-cards': WalletCards,
};

const hasUnread = computed(() => unreadCount.value > 0);
const visibleCount = computed(() => (unreadCount.value > 99 ? '99+' : unreadCount.value));

const toneClasses = (level) => {
    if (level === 'success') {
        return 'border-emerald-200/80 bg-emerald-50/80 text-emerald-700';
    }

    if (level === 'warning') {
        return 'border-amber-200/80 bg-amber-50/80 text-amber-700';
    }

    if (level === 'danger') {
        return 'border-rose-200/80 bg-rose-50/80 text-rose-700';
    }

    return 'border-cyan-200/80 bg-cyan-50/80 text-cyan-700';
};

const resolveIcon = (item) => iconMap[item.icon] || iconMap[item.type] || iconMap.default;

const formatNotificationDate = (value) => formatDate(value, {
    hour: '2-digit',
    minute: '2-digit',
});

const closeDropdown = () => {
    isOpen.value = false;
};

const syncAudioElement = (url) => {
    if (!url) {
        audio.value = null;
        audioUnlocked.value = false;
        return;
    }

    if (audio.value?.src === url) {
        return;
    }

    audio.value?.pause?.();

    const element = new Audio(url);
    element.preload = 'auto';
    audio.value = element;
    audioUnlocked.value = false;

    if (hasUserInteracted.value) {
        void primeAudioPlayback();
    }
};

const primeAudioPlayback = async () => {
    if (!audio.value || audioUnlocked.value || !hasUserInteracted.value) {
        return;
    }

    try {
        const previousMuted = audio.value.muted;
        const previousVolume = audio.value.volume;

        audio.value.muted = true;
        audio.value.volume = 0;
        await audio.value.play();
        audio.value.pause();
        audio.value.currentTime = 0;
        audio.value.muted = previousMuted;
        audio.value.volume = previousVolume;
        audioUnlocked.value = true;
    } catch {
        audio.value.muted = false;
        audio.value.volume = 1;
    }
};

const registerInteraction = () => {
    if (hasUserInteracted.value) {
        return;
    }

    hasUserInteracted.value = true;
    void primeAudioPlayback();
};

const playNotificationSound = async () => {
    if (!audio.value || !hasUserInteracted.value) {
        return;
    }

    try {
        await primeAudioPlayback();
        audio.value.currentTime = 0;
        audio.value.muted = false;
        audio.value.volume = 1;
        await audio.value.play();
    } catch {
        // Mobile browsers can still block playback until they see a direct user gesture.
    }
};

const applySummary = (summary, allowSound = false) => {
    const nextItems = Array.isArray(summary?.items) ? summary.items : [];
    const nextUnreadCount = Number(summary?.unread_count ?? 0);
    const nextSoundUrl = summary?.sound_url ?? null;

    items.value = nextItems;
    unreadCount.value = nextUnreadCount;
    soundUrl.value = nextSoundUrl;

    syncAudioElement(nextSoundUrl);

    if (allowSound && hasBooted.value && nextUnreadCount > lastUnreadCount.value) {
        void playNotificationSound();
    }

    lastUnreadCount.value = nextUnreadCount;
    hasBooted.value = true;
};

const fetchNotifications = async (allowSound = false) => {
    try {
        isLoading.value = true;
        const { data } = await axios.get(route('notifications.index'), {
            params: { limit: 10 },
        });

        applySummary(data, allowSound);
    } catch {
        // Keep the last known state if polling fails temporarily.
    } finally {
        isLoading.value = false;
    }
};

const markAsRead = async (item) => {
    if (!item?.is_unread) {
        return true;
    }

    await axios.post(route('notifications.read', { notification: item.id }));

    item.is_unread = false;
    item.read_at = new Date().toISOString();
    unreadCount.value = Math.max(0, unreadCount.value - 1);
    lastUnreadCount.value = unreadCount.value;

    return true;
};

const openNotification = async (item) => {
    try {
        await markAsRead(item);
    } finally {
        closeDropdown();

        if (item?.action_url) {
            router.visit(item.action_url);
        }
    }
};

const markAllAsRead = async () => {
    if (!hasUnread.value) {
        return;
    }

    try {
        isMarkingAll.value = true;
        await axios.post(route('notifications.read-all'));
        items.value = items.value.map((item) => ({
            ...item,
            is_unread: false,
            read_at: item.read_at ?? new Date().toISOString(),
        }));
        unreadCount.value = 0;
        lastUnreadCount.value = 0;
    } finally {
        isMarkingAll.value = false;
    }
};

const toggleDropdown = async () => {
    registerInteraction();
    isOpen.value = !isOpen.value;

    if (isOpen.value) {
        await fetchNotifications(false);
    }
};

const handleDocumentClick = (event) => {
    if (!isOpen.value || window.matchMedia('(max-width: 639px)').matches) {
        return;
    }

    if (!dropdownRef.value?.contains(event.target)) {
        closeDropdown();
    }
};

const handleKeydown = (event) => {
    registerInteraction();

    if (event.key === 'Escape') {
        closeDropdown();
    }
};

watch(initialSummary, (summary) => {
    applySummary(summary, false);
}, { deep: true, immediate: true });

onMounted(() => {
    document.addEventListener('click', handleDocumentClick, true);
    window.addEventListener('pointerdown', registerInteraction, { passive: true });
    window.addEventListener('touchstart', registerInteraction, { passive: true });
    window.addEventListener('keydown', handleKeydown, { passive: true });

    void fetchNotifications(false);
    pollingTimer = window.setInterval(() => {
        void fetchNotifications(true);
    }, 25000);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick, true);
    window.removeEventListener('pointerdown', registerInteraction);
    window.removeEventListener('touchstart', registerInteraction);
    window.removeEventListener('keydown', handleKeydown);

    if (pollingTimer) {
        window.clearInterval(pollingTimer);
    }

    audio.value?.pause?.();
});
</script>

<template>
    <div ref="dropdownRef" class="relative">
        <button
            type="button"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-[18px] border border-white/65 bg-white/65 text-slate-600 transition hover:bg-white"
            aria-label="فتح الإشعارات"
            @click="toggleDropdown"
        >
            <BellRing class="h-4 w-4" />
            <span
                v-if="hasUnread"
                class="absolute -right-1 -top-1 inline-flex min-w-[1.4rem] items-center justify-center rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-black text-white shadow-sm"
            >
                {{ visibleCount }}
            </span>
        </button>

        <Teleport to="body">
            <transition
                enter-active-class="duration-200 ease-out"
                enter-from-class="translate-y-3 scale-95 opacity-0"
                enter-to-class="translate-y-0 scale-100 opacity-100"
                leave-active-class="duration-150 ease-in"
                leave-from-class="translate-y-0 scale-100 opacity-100"
                leave-to-class="translate-y-3 scale-95 opacity-0"
            >
                <div
                    v-if="isOpen"
                    class="fixed inset-0 z-[90] flex items-center justify-center p-4 sm:hidden"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="mobile-notification-title"
                >
                    <button
                        type="button"
                        class="absolute inset-0 bg-slate-950/25 backdrop-blur-[3px]"
                        aria-label="إغلاق الإشعارات"
                        @click="closeDropdown"
                    />

                    <section class="relative z-10 flex max-h-[82dvh] w-full max-w-[24rem] flex-col overflow-hidden rounded-[26px] border border-white/75 bg-white/95 p-4 shadow-[0_32px_90px_-38px_rgba(15,23,42,0.65)] backdrop-blur-2xl">
                        <div class="flex items-start justify-between gap-3 border-b border-slate-200/70 pb-3">
                            <div class="min-w-0 text-right">
                                <h3 id="mobile-notification-title" class="text-base font-black text-slate-950">
                                    الإشعارات
                                </h3>
                                <p class="mt-1 text-xs leading-6 text-slate-500">
                                    آخر التنبيهات والردود بين الإدارة والعميل.
                                </p>
                            </div>

                            <button
                                type="button"
                                class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-[18px] border border-slate-200 bg-slate-50 text-slate-600 transition hover:bg-white"
                                aria-label="إغلاق الإشعارات"
                                @click="closeDropdown"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="mt-3 flex items-center justify-between gap-3">
                            <span class="rounded-full bg-teal-50 px-3 py-1.5 text-xs font-bold text-teal-700">
                                {{ unreadCount }} غير مقروء
                            </span>

                            <button
                                type="button"
                                class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="!hasUnread || isMarkingAll"
                                @click="markAllAsRead"
                            >
                                تعليم الكل
                            </button>
                        </div>

                        <div class="mt-4 space-y-3 overflow-y-auto pr-1">
                            <div
                                v-if="isLoading && items.length === 0"
                                class="space-y-3"
                            >
                                <div
                                    v-for="index in 3"
                                    :key="index"
                                    class="h-20 animate-pulse rounded-[18px] border border-slate-200/70 bg-slate-100/80"
                                />
                            </div>

                            <div
                                v-else-if="items.length === 0"
                                class="rounded-[20px] border border-dashed border-slate-200/80 bg-slate-50/70 px-5 py-8 text-center"
                            >
                                <p class="text-sm font-bold text-slate-700">لا توجد إشعارات جديدة الآن</p>
                                <p class="mt-2 text-xs leading-6 text-slate-500">
                                    ستظهر هنا إشعارات المستندات والتحصيلات ومتابعة العملاء.
                                </p>
                            </div>

                            <button
                                v-for="item in items"
                                :key="item.id"
                                type="button"
                                class="block w-full rounded-[20px] border px-4 py-4 text-right transition active:scale-[0.99]"
                                :class="item.is_unread ? 'border-teal-200/80 bg-teal-50/80' : 'border-slate-200/70 bg-slate-50/80'"
                                @click="openNotification(item)"
                            >
                                <div class="flex items-start gap-3">
                                    <div
                                        class="mt-1 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border"
                                        :class="toneClasses(item.level)"
                                    >
                                        <component :is="resolveIcon(item)" class="h-4.5 w-4.5" />
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <h4 class="truncate text-sm font-black text-slate-900">
                                                    {{ item.title }}
                                                </h4>
                                                <p class="mt-1 line-clamp-2 text-xs leading-6 text-slate-600">
                                                    {{ item.message }}
                                                </p>
                                            </div>

                                            <span
                                                v-if="item.is_unread"
                                                class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-rose-500"
                                            />
                                        </div>

                                        <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                            <span>{{ formatNotificationDate(item.created_at) }}</span>
                                            <span v-if="item.sender_name">•</span>
                                            <span v-if="item.sender_name">
                                                {{ item.sender_name }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </button>
                        </div>
                    </section>
                </div>
            </transition>
        </Teleport>

        <transition
            enter-active-class="duration-200 ease-out"
            enter-from-class="translate-y-2 scale-95 opacity-0"
            enter-to-class="translate-y-0 scale-100 opacity-100"
            leave-active-class="duration-150 ease-in"
            leave-from-class="translate-y-0 scale-100 opacity-100"
            leave-to-class="translate-y-2 scale-95 opacity-0"
        >
            <section
                v-if="isOpen"
                class="absolute right-0 top-14 z-50 hidden w-[24rem] flex-col rounded-[26px] border border-white/70 bg-white/92 p-4 shadow-[0_25px_70px_-35px_rgba(15,23,42,0.45)] backdrop-blur-2xl sm:flex"
            >
                <div class="flex items-start justify-between gap-3 border-b border-slate-200/70 pb-3">
                    <div class="min-w-0 text-right">
                        <h3 class="text-sm font-black text-slate-950">الإشعارات</h3>
                        <p class="mt-1 text-xs leading-6 text-slate-500">
                            تابع آخر التنبيهات بين الإدارة والعميل من مكان واحد.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="!hasUnread || isMarkingAll"
                        @click="markAllAsRead"
                    >
                        تعليم الكل
                    </button>
                </div>

                <div class="mt-4 max-h-[26rem] space-y-3 overflow-y-auto">
                    <div
                        v-if="isLoading && items.length === 0"
                        class="space-y-3"
                    >
                        <div
                            v-for="index in 3"
                            :key="index"
                            class="h-20 animate-pulse rounded-[18px] border border-slate-200/70 bg-slate-100/80"
                        />
                    </div>

                    <div
                        v-else-if="items.length === 0"
                        class="rounded-[20px] border border-dashed border-slate-200/80 bg-slate-50/70 px-5 py-8 text-center"
                    >
                        <p class="text-sm font-bold text-slate-700">لا توجد إشعارات جديدة الآن</p>
                        <p class="mt-2 text-xs leading-6 text-slate-500">
                            ستظهر هنا إشعارات المستندات والتحصيلات ومتابعة العملاء.
                        </p>
                    </div>

                    <button
                        v-for="item in items"
                        :key="item.id"
                        type="button"
                        class="group block w-full rounded-[20px] border px-4 py-4 text-right transition hover:-translate-y-0.5 hover:border-teal-200 hover:bg-white"
                        :class="item.is_unread ? 'border-teal-200/80 bg-teal-50/70 shadow-[0_16px_28px_-24px_rgba(13,148,136,0.5)]' : 'border-slate-200/70 bg-slate-50/80'"
                        @click="openNotification(item)"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="mt-1 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border"
                                :class="toneClasses(item.level)"
                            >
                                <component :is="resolveIcon(item)" class="h-4.5 w-4.5" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <h4 class="truncate text-sm font-black text-slate-900">
                                            {{ item.title }}
                                        </h4>
                                        <p class="mt-1 line-clamp-2 text-xs leading-6 text-slate-600">
                                            {{ item.message }}
                                        </p>
                                    </div>

                                    <span
                                        v-if="item.is_unread"
                                        class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-rose-500"
                                    />
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                                    <span>{{ formatNotificationDate(item.created_at) }}</span>
                                    <span v-if="item.sender_name">•</span>
                                    <span v-if="item.sender_name">
                                        {{ item.sender_name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </button>
                </div>
            </section>
        </transition>
    </div>
</template>
