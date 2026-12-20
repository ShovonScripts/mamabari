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
    <div
        v-if="visible"
        role="region"
        aria-label="Cookie preferences"
        class="border-line bg-paper fixed right-4 bottom-4 left-4 z-50 mx-auto max-w-3xl rounded-xl border p-5 shadow-2xl"
    >
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-sm">
                <p class="text-ink font-semibold">We value your privacy</p>
                <p class="mt-1 text-xs leading-relaxed text-stone-600">
                    We use strictly necessary cookies to run your basket and secure checkout.
                    Optional analytics and marketing cookies are only enabled with your consent.
                    Read our
                    <Link href="/cookie-policy" class="text-brand-green underline">
                        Cookie Policy </Link
                    >.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <UiButton
                    variant="secondary"
                    size="sm"
                    @click="saveConsent({ analytics: false, marketing: false })"
                >
                    Reject optional
                </UiButton>
                <UiButton variant="ghost" size="sm" @click="showPreferences = !showPreferences">
                    Preferences
                </UiButton>
                <UiButton size="sm" @click="saveConsent({ analytics: true, marketing: true })">
                    Accept all
                </UiButton>
            </div>
        </div>

        <div v-if="showPreferences" class="border-line mt-4 space-y-2 border-t pt-4 text-xs">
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
            <div class="pt-2">
                <UiButton size="sm" @click="saveConsent({ analytics, marketing })">
                    Save preferences
                </UiButton>
            </div>
        </div>
    </div>
</template>
