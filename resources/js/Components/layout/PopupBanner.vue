<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';

interface PopupBannerData {
    id: number;
    title: string;
    subtitle: string | null;
    cta_label: string | null;
    cta_url: string | null;
    image_url: string;
    version: number;
}

const page = usePage<{
    popupBanner?: PopupBannerData | null;
}>();

const banner = computed(() => page.props.popupBanner ?? null);
const isOpen = ref(false);
let openTimer: ReturnType<typeof setTimeout> | null = null;

function storageKey(data: PopupBannerData): string {
    return `mamabari_popup_dismissed_${data.id}_${data.version}`;
}

function isExternalUrl(url: string): boolean {
    return url.startsWith('http://') || url.startsWith('https://');
}

function dismiss(): void {
    isOpen.value = false;
    if (banner.value) {
        try {
            window.localStorage.setItem(storageKey(banner.value), '1');
        } catch {
            // Ignore storage restrictions
        }
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && isOpen.value) {
        dismiss();
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);

    const data = banner.value;
    if (!data || !data.image_url) {
        return;
    }

    try {
        if (window.localStorage.getItem(storageKey(data)) === '1') {
            return;
        }
    } catch {
        // Proceed if localStorage is unavailable
    }

    openTimer = setTimeout(() => {
        isOpen.value = true;
    }, 1200);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeydown);
    if (openTimer) {
        clearTimeout(openTimer);
    }
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="isOpen && banner"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            :aria-label="banner.title"
            @click.self="dismiss"
        >
            <Transition
                appear
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="translate-y-4 scale-95 opacity-0"
                enter-to-class="translate-y-0 scale-100 opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="translate-y-0 scale-100 opacity-100"
                leave-to-class="translate-y-2 scale-95 opacity-0"
            >
                <div
                    class="border-brand-gold/50 bg-paper relative w-full max-w-md overflow-hidden rounded-2xl border-2 shadow-2xl"
                >
                    <button
                        type="button"
                        aria-label="Close popup banner"
                        class="text-ink hover:bg-brand-green absolute top-3 right-3 z-10 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-white/95 shadow-md transition hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F2B705]"
                        @click="dismiss"
                    >
                        <X class="h-4 w-4" />
                    </button>

                    <!-- Clickable image -->
                    <a
                        v-if="banner.cta_url && isExternalUrl(banner.cta_url)"
                        :href="banner.cta_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block overflow-hidden"
                        @click="dismiss"
                    >
                        <img
                            :src="banner.image_url"
                            :alt="banner.title"
                            class="max-h-[70vh] w-full object-cover transition duration-500 hover:scale-[1.02]"
                        />
                    </a>
                    <Link
                        v-else-if="banner.cta_url"
                        :href="banner.cta_url"
                        class="block overflow-hidden"
                        @click="dismiss"
                    >
                        <img
                            :src="banner.image_url"
                            :alt="banner.title"
                            class="max-h-[70vh] w-full object-cover transition duration-500 hover:scale-[1.02]"
                        />
                    </Link>
                    <div v-else class="overflow-hidden">
                        <img
                            :src="banner.image_url"
                            :alt="banner.title"
                            class="max-h-[70vh] w-full object-cover"
                        />
                    </div>

                    <!-- Optional caption & CTA bar -->
                    <div
                        v-if="banner.subtitle || banner.cta_label"
                        class="border-line bg-paper flex flex-col gap-3 border-t p-5 text-center"
                    >
                        <p v-if="banner.subtitle" class="text-sm text-stone-700">
                            {{ banner.subtitle }}
                        </p>

                        <a
                            v-if="
                                banner.cta_label && banner.cta_url && isExternalUrl(banner.cta_url)
                            "
                            :href="banner.cta_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="bg-brand-green hover:bg-brand-green-dark inline-flex items-center justify-center rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition"
                            @click="dismiss"
                        >
                            {{ banner.cta_label }}
                        </a>
                        <Link
                            v-else-if="banner.cta_label && banner.cta_url"
                            :href="banner.cta_url"
                            class="bg-brand-green hover:bg-brand-green-dark inline-flex items-center justify-center rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition"
                            @click="dismiss"
                        >
                            {{ banner.cta_label }}
                        </Link>
                    </div>
                </div>
            </Transition>
        </div>
    </Transition>
</template>
