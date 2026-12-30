<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import UiButton from '@/Components/ui/UiButton.vue';

const STORAGE_KEY = 'mamabari_cookie_consent_v1';

interface ConsentState {
    essential: true;
    analytics: boolean;
    marketing: boolean;
    updated_at: string;
}

const visible = ref(false);
const showPreferences = ref(false);
const analytics = ref(false);
const marketing = ref(false);

onMounted(() => {
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            visible.value = true;
        }
    } catch {
        visible.value = false;
    }
});

function saveConsent(state: Omit<ConsentState, 'essential' | 'updated_at'>): void {
    const payload: ConsentState = {
        essential: true,
        analytics: state.analytics,
        marketing: state.marketing,
        updated_at: new Date().toISOString(),
    };

    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
    } catch {
        // ignore storage errors
    }

    visible.value = false;
    showPreferences.value = false;
}
</script>

<template>
    <Transition
        enter-active-class="transition-[transform,opacity] duration-260 ease-[cubic-bezier(0.23,1,0.32,1)]"
        enter-from-class="translate-y-6 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition-[transform,opacity] duration-180 ease-out"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-4 opacity-0"
    >
        <div
            v-if="visible"
            role="region"
            aria-label="Cookie preferences"
            class="border-line bg-paper/98 fixed right-3 bottom-3 left-3 z-40 mx-auto max-w-2xl rounded-xl border p-4 shadow-xl backdrop-blur-sm sm:right-4 sm:bottom-4 sm:left-4"
        >
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs leading-relaxed text-stone-600">
                    <p class="text-ink text-sm font-semibold">Cookie preferences</p>
                    <p class="mt-0.5">
                        Essential cookies run your basket and checkout. Optional cookies require
                        consent.
                        <Link href="/cookie-policy" class="text-brand-green font-medium underline">
                            Cookie Policy
                        </Link>
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <UiButton
                        variant="secondary"
                        size="sm"
                        @click="saveConsent({ analytics: false, marketing: false })"
                    >
                        Reject
                    </UiButton>
                    <UiButton variant="ghost" size="sm" @click="showPreferences = !showPreferences">
                        Manage
                    </UiButton>
                    <UiButton size="sm" @click="saveConsent({ analytics: true, marketing: true })">
                        Accept all
                    </UiButton>
                </div>
            </div>

            <div v-if="showPreferences" class="border-line mt-3 space-y-2 border-t pt-3 text-xs">
                <label class="flex items-center gap-2">
                    <input type="checkbox" checked disabled class="accent-[#0B5D3B]" />
                    <span class="text-ink font-medium">Strictly necessary (always active)</span>
                </label>
                <label class="flex cursor-pointer items-center gap-2">
                    <input v-model="analytics" type="checkbox" class="accent-[#0B5D3B]" />
                    <span>Analytics cookies (helps us improve the shop)</span>
                </label>
                <label class="flex cursor-pointer items-center gap-2">
                    <input v-model="marketing" type="checkbox" class="accent-[#0B5D3B]" />
                    <span>Marketing cookies</span>
                </label>
                <div class="pt-1">
                    <UiButton size="sm" @click="saveConsent({ analytics, marketing })">
                        Save preferences
                    </UiButton>
                </div>
            </div>
        </div>
    </Transition>
</template>
