<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();

const branding = computed(() => page.props.branding ?? {});
const brandLogoUrl = computed(() => branding.value.logo_url ?? null);
const englishBrandName = computed(() => (branding.value.english_name ?? 'Infinity-4Tech').toLowerCase());
</script>

<template>
    <div class="auth-stage">
        <div class="auth-glow auth-glow-a" />
        <div class="auth-glow auth-glow-b" />
        <div class="auth-glow auth-glow-c" />
        <div class="auth-grid" />

        <div class="relative z-10 w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="auth-shell">
                <div class="grid gap-10 lg:grid-cols-[0.9fr,1.1fr] lg:items-center">
                    <section class="auth-brand-panel">
                        <Link href="/" class="auth-brand-stack">
                            <div class="auth-logo">
                                <img
                                    v-if="brandLogoUrl"
                                    :src="brandLogoUrl"
                                    :alt="englishBrandName"
                                    class="h-full w-full object-contain"
                                />
                                <span v-else class="text-base font-black text-slate-900">Project Manager</span>
                            </div>

                            <div class="space-y-1">
                                <h1 class="auth-brand-title auth-typewriter" dir="ltr">
                                    {{ englishBrandName }}
                                </h1>
                            </div>
                        </Link>
                    </section>

                    <section class="auth-form-stage">
                        <slot />
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.auth-stage {
    position: relative;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background:
        radial-gradient(circle at top, rgba(45, 212, 191, 0.16), transparent 28%),
        radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.14), transparent 26%),
        linear-gradient(135deg, #06101f 0%, #0b1730 42%, #0f2f3a 100%);
}

.auth-grid {
    position: absolute;
    inset: 0;
    opacity: 0.14;
    background-image:
        linear-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.06) 1px, transparent 1px);
    background-size: 78px 78px;
    mask-image: radial-gradient(circle at center, black 45%, transparent 100%);
}

.auth-glow {
    position: absolute;
    border-radius: 999px;
    filter: blur(18px);
    opacity: 0.82;
    animation: drift 16s ease-in-out infinite;
}

.auth-glow-a {
    top: 10%;
    right: 8%;
    width: 22rem;
    height: 22rem;
    background: radial-gradient(circle, rgba(45, 212, 191, 0.32), transparent 70%);
}

.auth-glow-b {
    bottom: 8%;
    left: 6%;
    width: 26rem;
    height: 26rem;
    background: radial-gradient(circle, rgba(59, 130, 246, 0.26), transparent 72%);
    animation-duration: 22s;
}

.auth-glow-c {
    top: 46%;
    left: 48%;
    width: 16rem;
    height: 16rem;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.18), transparent 68%);
    animation-duration: 19s;
}

.auth-shell {
    position: relative;
    overflow: hidden;
    border-radius: 2.25rem;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background:
        linear-gradient(135deg, rgba(8, 15, 29, 0.9), rgba(12, 27, 47, 0.76)),
        rgba(255, 255, 255, 0.05);
    box-shadow:
        0 44px 120px -52px rgba(15, 23, 42, 0.78),
        inset 0 1px 0 rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(28px);
}

.auth-shell::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
        radial-gradient(circle at top right, rgba(45, 212, 191, 0.14), transparent 24%),
        radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.12), transparent 26%);
    pointer-events: none;
}

.auth-brand-panel {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem 2rem 2rem 2.5rem;
}

.auth-form-stage {
    position: relative;
    padding: 1rem 1rem 1rem 0;
}

.auth-logo {
    display: inline-flex;
    width: 6.75rem;
    height: 6.75rem;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 1.75rem;
    background: rgba(255, 255, 255, 0.96);
    box-shadow: 0 18px 38px -26px rgba(15, 23, 42, 0.8);
}

.auth-brand-stack {
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    text-align: center;
}

.auth-brand-title {
    display: inline-block;
    width: 14ch;
    overflow: hidden;
    white-space: nowrap;
    font-size: clamp(1.8rem, 2.6vw, 2.65rem);
    font-weight: 900;
    letter-spacing: -0.03em;
    color: white;
    text-transform: lowercase;
}

.auth-typewriter {
    border-left: 2px solid rgba(184, 255, 241, 0.92);
    animation:
        typing 4.6s steps(14, end) infinite,
        caret 0.9s step-end infinite;
}

@keyframes drift {
    0%,
    100% {
        transform: translate3d(0, 0, 0) scale(1);
    }

    35% {
        transform: translate3d(1.5rem, -1rem, 0) scale(1.05);
    }

    70% {
        transform: translate3d(-1rem, 1.25rem, 0) scale(0.98);
    }
}

@keyframes typing {
    0%,
    12% {
        width: 0;
    }

    55%,
    72% {
        width: 14ch;
    }

    100% {
        width: 0;
    }
}

@keyframes caret {
    0%,
    49% {
        border-color: rgba(184, 255, 241, 0.92);
    }

    50%,
    100% {
        border-color: transparent;
    }
}

@media (max-width: 1023px) {
    .auth-shell {
        border-radius: 1.9rem;
    }

    .auth-brand-panel {
        padding: 1.5rem 1.5rem 0;
    }

    .auth-form-stage {
        padding: 0 0.75rem 0.75rem;
    }
}

@media (prefers-reduced-motion: reduce) {
    .auth-glow {
        animation: none;
    }

    .auth-typewriter {
        width: 14ch;
        animation: none;
    }
}
</style>
