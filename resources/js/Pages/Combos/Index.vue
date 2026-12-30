<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Gift, ShoppingBag, Sparkles } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';
import { formatPence } from '@/Composables/useFormatPrice';

interface ComboItem {
    id: number;
    quantity: number;
    name: string;
    slug: string;
    price_pence: number;
    image_url: string | null;
}

interface Combo {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    image_url: string | null;
    combo_price_pence: number;
    regular_total_pence: number;
    savings_pence: number;
    savings_percent: number;
    is_featured: boolean;
    items: ComboItem[];
}

defineProps<{
    combos: Combo[];
}>();

const addingSlug = ref<string | null>(null);

function addCombo(slug: string): void {
    if (addingSlug.value !== null) return;
    addingSlug.value = slug;
    router.post(
        `/combos/${slug}/add`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                addingSlug.value = null;
            },
        },
    );
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Combo Deals &amp; Gift Bundles" />

        <!-- Heritage Banner Header (uses optimized WebP background) -->
        <section
            class="bg-alpona-hero relative overflow-hidden border-b border-[#E8C56E]/30 py-12 text-[#FFFDF8] sm:py-16"
        >
            <div
                class="absolute inset-0 bg-gradient-to-r from-[#1A0D40]/92 via-[#26145C]/80 to-[#0B5D3B]/65"
            />
            <div class="relative mx-auto max-w-7xl px-4 sm:px-6">
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-[#E8C56E]/40 bg-white/10 px-3 py-1 text-xs font-semibold text-[#FDE68A]"
                >
                    <Gift class="h-3.5 w-3.5" />
                    Curated Heritage Bundles · কম্বো অফার
                </div>
                <h1 class="mt-3 font-serif text-3xl font-bold tracking-tight sm:text-4xl">
                    Combo Deals &amp; Gift Sets
                </h1>
                <p class="mt-2 max-w-2xl text-sm text-[#F3E7D3] sm:text-base">
                    Thoughtfully paired Bangladeshi clothing, books, handicrafts, and Sylheti tea
                    bundles at special savings — dispatched from London across the UK.
                </p>
            </div>
        </section>

        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
            <UiEmptyState
                v-if="combos.length === 0"
                title="No active combo deals right now"
                description="Check back soon for new curated gift bundles, or explore our full catalogue."
                cta-label="Browse Shop"
                cta-href="/shop"
            />

            <div v-else class="grid grid-cols-1 gap-8 lg:grid-cols-2">
                <article
                    v-for="combo in combos"
                    :key="combo.id"
                    class="border-line bg-paper card-hover-lift flex flex-col overflow-hidden rounded-2xl border shadow-sm"
                >
                    <div class="relative aspect-[16/9] overflow-hidden bg-[#F6EFE2]">
                        <img
                            v-if="combo.image_url"
                            :src="combo.image_url"
                            :alt="combo.title"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-cover transition-transform duration-500 hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center text-stone-400"
                        >
                            <Gift class="h-12 w-12" />
                        </div>

                        <div class="absolute top-3 left-3 flex flex-wrap gap-2">
                            <span
                                v-if="combo.savings_percent > 0"
                                class="rounded-full bg-[#B92B27] px-3 py-1 text-xs font-bold text-white shadow"
                            >
                                Save {{ formatPence(combo.savings_pence) }} (-{{
                                    combo.savings_percent
                                }}%)
                            </span>
                            <span
                                v-if="combo.is_featured"
                                class="inline-flex items-center gap-1 rounded-full bg-[#F2B705] px-3 py-1 text-xs font-bold text-stone-900 shadow"
                            >
                                <Sparkles class="h-3 w-3" />
                                Featured
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-6">
                        <h2 class="text-ink font-serif text-2xl font-semibold">
                            {{ combo.title }}
                        </h2>
                        <p v-if="combo.description" class="mt-2 text-sm text-stone-600">
                            {{ combo.description }}
                        </p>

                        <!-- Included Items -->
                        <div class="border-line mt-5 rounded-xl border bg-[#FBF8F1] p-4">
                            <p
                                class="text-xs font-semibold tracking-wider text-stone-500 uppercase"
                            >
                                What's Included ({{ combo.items.length }} items)
                            </p>
                            <ul class="mt-3 space-y-2.5">
                                <li
                                    v-for="item in combo.items"
                                    :key="item.id"
                                    class="flex items-center gap-3 text-sm"
                                >
                                    <img
                                        v-if="item.image_url"
                                        :src="item.image_url"
                                        :alt="item.name"
                                        class="border-line h-10 w-10 rounded-lg border object-cover"
                                    />
                                    <div
                                        v-else
                                        class="border-line bg-paper flex h-10 w-10 items-center justify-center rounded-lg border text-xs text-stone-400"
                                    >
                                        {{ item.quantity }}x
                                    </div>
                                    <Link
                                        :href="`/product/${item.slug}`"
                                        class="text-ink hover:text-brand-green flex-1 font-medium hover:underline"
                                    >
                                        {{ item.quantity }}× {{ item.name }}
                                    </Link>
                                    <span class="text-xs text-stone-500">
                                        {{ formatPence(item.price_pence * item.quantity) }}
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <div
                            class="border-line mt-6 flex flex-wrap items-center justify-between gap-4 border-t pt-5"
                        >
                            <div>
                                <div class="flex items-baseline gap-2.5">
                                    <span class="text-brand-green font-serif text-2xl font-bold">
                                        {{ formatPence(combo.combo_price_pence) }}
                                    </span>
                                    <span
                                        v-if="combo.regular_total_pence > combo.combo_price_pence"
                                        class="text-sm text-stone-400 line-through"
                                    >
                                        {{ formatPence(combo.regular_total_pence) }}
                                    </span>
                                </div>
                                <p class="text-xs text-stone-500">Inc. UK VAT where applicable</p>
                            </div>

                            <UiButton
                                :loading="addingSlug === combo.slug"
                                :disabled="addingSlug !== null && addingSlug !== combo.slug"
                                @click="addCombo(combo.slug)"
                            >
                                <ShoppingBag class="h-4 w-4" />
                                Add Combo to Basket
                            </UiButton>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </StorefrontLayout>
</template>
