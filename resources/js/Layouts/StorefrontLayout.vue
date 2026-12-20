<script setup lang="ts">
import { watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SiteHeader from '@/Components/layout/SiteHeader.vue';
import SiteFooter from '@/Components/layout/SiteFooter.vue';
import CookieBanner from '@/Components/layout/CookieBanner.vue';
import PopupBanner from '@/Components/layout/PopupBanner.vue';
import UiToastContainer from '@/Components/ui/UiToastContainer.vue';
import { useToast } from '@/Composables/useToast';

const page = usePage<{
    flash?: { success?: string | null; error?: string | null };
}>();

const toast = useToast();

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div class="bg-bengal-canvas text-ink flex min-h-screen flex-col">
        <a
            href="#main-content"
            class="focus:bg-brand-green sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:px-4 focus:py-2 focus:text-white"
        >
            Skip to content
        </a>

        <SiteHeader />

        <main id="main-content" class="flex-1">
            <slot />
        </main>

        <SiteFooter />
        <PopupBanner />
        <CookieBanner />
        <UiToastContainer />
    </div>
</template>
