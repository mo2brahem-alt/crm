<script setup>
import EmptyState from '@/Components/EmptyState.vue';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { getDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import pdfWorker from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

GlobalWorkerOptions.workerSrc = pdfWorker;

const props = defineProps({
    src: {
        type: String,
        default: null,
    },
    title: {
        type: String,
        default: '',
    },
});

const container = ref(null);
const isLoading = ref(true);
const errorMessage = ref('');
const pageCount = ref(0);
const renderToken = ref(0);
let resizeTimeout = null;

const hasSource = computed(() => Boolean(props.src));

function resetState() {
    isLoading.value = true;
    errorMessage.value = '';
    pageCount.value = 0;
}

function waitForAnimationFrame() {
    return new Promise((resolve) => window.requestAnimationFrame(resolve));
}

async function renderDocument() {
    const currentToken = ++renderToken.value;

    if (!hasSource.value) {
        resetState();
        errorMessage.value = 'تعذرت معاينة الملف لعدم توفر رابط العرض الآمن.';
        isLoading.value = false;
        return;
    }

    resetState();

    try {
        const loadingTask = getDocument({
            url: props.src,
            withCredentials: true,
            useSystemFonts: true,
        });

        const pdf = await loadingTask.promise;

        if (currentToken !== renderToken.value) {
            return;
        }

        pageCount.value = pdf.numPages;
        await nextTick();
        await waitForAnimationFrame();

        const containerWidth = container.value?.clientWidth ?? 960;

        for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
            const page = await pdf.getPage(pageNumber);

            if (currentToken !== renderToken.value) {
                return;
            }

            const unscaledViewport = page.getViewport({ scale: 1 });
            const scale = Math.min(1.85, Math.max(1.15, (containerWidth - 56) / unscaledViewport.width));
            const viewport = page.getViewport({ scale });
            const canvas = container.value?.querySelector(`[data-pdf-page="${pageNumber}"]`);

            if (!(canvas instanceof HTMLCanvasElement)) {
                continue;
            }

            const outputScale = window.devicePixelRatio || 1;
            const context = canvas.getContext('2d', { alpha: false });

            if (!context) {
                continue;
            }

            canvas.width = Math.floor(viewport.width * outputScale);
            canvas.height = Math.floor(viewport.height * outputScale);
            canvas.style.width = `${Math.floor(viewport.width)}px`;
            canvas.style.height = `${Math.floor(viewport.height)}px`;

            context.setTransform(outputScale, 0, 0, outputScale, 0, 0);
            context.imageSmoothingEnabled = true;
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, viewport.width, viewport.height);

            await page.render({
                canvasContext: context,
                viewport,
            }).promise;
        }

        if (currentToken === renderToken.value) {
            isLoading.value = false;
        }
    } catch (error) {
        if (currentToken !== renderToken.value) {
            return;
        }

        errorMessage.value = 'تعذر تحميل ملف PDF داخل البوابة. قد تكون صلاحية الرابط انتهت أو أن المتصفح منع قراءة الملف المضمن.';
        isLoading.value = false;
        pageCount.value = 0;
    }
}

function handleResize() {
    window.clearTimeout(resizeTimeout);
    resizeTimeout = window.setTimeout(() => {
        renderDocument();
    }, 180);
}

onMounted(() => {
    renderDocument();
    window.addEventListener('resize', handleResize, { passive: true });
});

onBeforeUnmount(() => {
    renderToken.value += 1;
    window.removeEventListener('resize', handleResize);
    window.clearTimeout(resizeTimeout);
});

watch(() => props.src, () => {
    renderDocument();
});
</script>

<template>
    <div ref="container" class="relative min-h-[68vh]">
        <div v-if="isLoading && !pageCount" class="space-y-6 py-4">
            <div
                v-for="index in 2"
                :key="index"
                class="mx-auto h-[68vh] w-full max-w-5xl animate-pulse rounded-[1.5rem] border border-white/10 bg-white/90 shadow-[0_25px_60px_-35px_rgba(15,23,42,0.45)]"
            />
        </div>

        <div v-else-if="errorMessage" class="py-4">
            <EmptyState title="تعذرت معاينة ملف PDF" :description="errorMessage" />
        </div>

        <div v-else class="space-y-6 py-4">
            <div
                v-for="pageNumber in pageCount"
                :key="pageNumber"
                class="mx-auto flex w-full justify-center"
            >
                <canvas
                    :data-pdf-page="pageNumber"
                    :aria-label="`${title || 'ملف PDF'} - صفحة ${pageNumber}`"
                    class="max-w-full rounded-[1.5rem] border border-white/10 bg-white shadow-[0_25px_60px_-35px_rgba(15,23,42,0.45)]"
                    draggable="false"
                />
            </div>
        </div>

        <div
            v-if="isLoading && pageCount"
            class="pointer-events-none absolute inset-0 z-10 flex items-start justify-center bg-slate-950/8 py-6"
        >
            <div class="rounded-full border border-white/70 bg-white/90 px-4 py-2 text-sm font-semibold text-slate-700 shadow-lg">
                جارٍ تجهيز صفحات الملف للقراءة...
            </div>
        </div>
    </div>
</template>
