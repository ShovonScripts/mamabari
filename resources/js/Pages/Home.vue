<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Gift, PackageCheck, RotateCcw, ShieldCheck, Truck } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import AlponaDivider from '@/Components/ui/AlponaDivider.vue';
import ProductCard from '@/Components/product/ProductCard.vue';
import { formatPence } from '@/Composables/useFormatPrice';
import type { CategorySummary, ProductCardItem } from '@/types/catalogue';

interface FeaturedCombo {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    image_url: string | null;
    combo_price_pence: number;
    regular_total_pence: number;
    savings_pence: number;
    savings_percent: number;
    items_count: number;
}

interface HomepageSectionItem {
    id: number;
    type: string;
    title: string | null;
    config: {
        subtitle?: string;
        body?: string;
        cta_label?: string;
        cta_url?: string;
    };
}

defineProps<{
    heroBanner?: {
        title: string;
        subtitle: string | null;
        cta_label: string | null;
        cta_url: string | null;
    } | null;
    categories: CategorySummary[];
    featuredProducts: ProductCardItem[];
    featuredCombos?: FeaturedCombo[];
    homepageSections?: HomepageSectionItem[];
}>();

const page = usePage<{
    store?: {
        free_shipping_threshold_pence?: number;
    };
}>();

const freeShippingThreshold = computed(() =>
    formatPence(page.props.store?.free_shipping_threshold_pence ?? 6000),
);

const culturalPillars = [
    {
        bn: 'ঢাকাই জামদানি',
        en: 'Handwoven Textiles',
        href: '/category/clothing',
        color: 'bg-brand-green-soft text-brand-green border-brand-green/25 hover:border-brand-green/50',
    },
    {
        bn: 'বাংলা সাহিত্য',
        en: 'Bengali & English Books',
        href: '/category/books',
        color: 'bg-brand-indigo-soft text-brand-indigo border-brand-indigo/25 hover:border-brand-indigo/50',
    },
    {
        bn: 'নকশী কাঁথা',
        en: 'Folk Handicrafts',
        href: '/category/handicrafts',
        color: 'bg-brand-terracotta-soft text-brand-terracotta border-brand-terracotta/25 hover:border-brand-terracotta/50',
    },
    {
        bn: 'বাংলার স্বাদ',
        en: 'Sylheti Tea & Pantry',
        href: '/category/pantry',
        color: 'bg-brand-gold-soft text-[#8B6116] border-brand-gold/35 hover:border-brand-gold',
    },
];

function categoryStyle(slug: string): {
    paper: string;
    tape: string;
    tilt: string;
    accent: string;
    bn: string;
} {
    switch (slug) {
        case 'clothing':
            return {
                paper: 'bg-[#F8F3E6]',
                tape: 'bg-[#0B5D3B]/75 -rotate-3',
                tilt: '-rotate-[1.4deg]',
                accent: 'text-brand-green',
                bn: 'পোশাক ও শাড়ি',
            };
        case 'books':
            return {
                paper: 'bg-[#F2EFE7]',
                tape: 'bg-[#1B365D]/75 rotate-2',
                tilt: 'rotate-[1.1deg]',
                accent: 'text-brand-indigo',
                bn: 'বাংলা ও ইংরেজি বই',
            };
        case 'handicrafts':
            return {
                paper: 'bg-[#F6EDE0]',
                tape: 'bg-[#A84A2C]/75 -rotate-2',
                tilt: '-rotate-[1deg]',
                accent: 'text-brand-terracotta',
                bn: 'কারু ও হস্তশিল্প',
            };
        case 'pantry':
            return {
                paper: 'bg-[#FBF3DC]',
                tape: 'bg-[#C9932B]/80 rotate-3',
                tilt: 'rotate-[1.5deg]',
                accent: 'text-[#8B6116]',
                bn: 'বাংলার স্বাদ ও চা',
            };
        default:
            return {
                paper: 'bg-[#FFFDF8]',
                tape: 'bg-[#C9932B]/70 -rotate-1',
                tilt: 'rotate-0',
                accent: 'text-brand-green',
                bn: 'সংগ্রহ',
            };
    }
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Bangladeshi Craft, Literature &amp; Clothing in the UK" />

        <!-- Bespoke Nakshi Kantha Hero Band -->
        <section class="bg-alpona-hero border-brand-gold/60 relative overflow-hidden border-b-2">
            <div class="relative z-10 mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-20">
                <div
                    class="max-w-2xl rounded-2xl border border-[#E8C56E]/45 bg-[#1E104A]/88 p-6 shadow-2xl backdrop-blur-[2px] sm:p-10"
                >
                    <p class="text-sm font-semibold tracking-wide text-[#F2B705]">
                        বাংলার ঐতিহ্য, সাহিত্য ও নকশী কাঁথা · UK Boutique
                    </p>
                    <h1
                        class="mt-3 font-serif text-3xl font-semibold tracking-tight text-[#FFFDF8] sm:text-5xl"
                    >
                        {{
                            heroBanner?.title ??
                            'Bangladeshi heritage, curated for modern UK homes.'
                        }}
                    </h1>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-[#F3E7D3] sm:text-lg">
                        {{
                            heroBanner?.subtitle ??
                            'Discover handwoven Jamdani sarees, breathable cotton Panjabis, Bengali and English literature, terracotta crafts, and Sylheti teas — all held in UK stock.'
                        }}
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <UiButton
                            :href="heroBanner?.cta_url ?? '/shop'"
                            size="lg"
                            class="!bg-[#F2B705] !text-[#1E104A] hover:!bg-[#FFD24C]"
                        >
                            {{ heroBanner?.cta_label ?? 'Explore the catalogue' }}
                        </UiButton>
                        <UiButton
                            href="/category/books"
                            variant="secondary"
                            size="lg"
                            class="!border-[#E8C56E]/70 !bg-[#FFFDF8]/10 !text-[#FFFDF8] hover:!bg-[#FFFDF8]/20"
                        >
                            বাংলা সাহিত্য · Books
                        </UiButton>
                    </div>
                </div>
            </div>
        </section>

        <!-- Clickable Cultural Pillars Strip -->
        <section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <Link
                    v-for="pillar in culturalPillars"
                    :key="pillar.bn"
                    :href="pillar.href"
                    :class="[
                        'rounded-xl border px-4 py-3.5 text-center shadow-2xs transition-[transform,border-color,box-shadow] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)] active:scale-[0.98]',
                        pillar.color,
                    ]"
                >
                    <p class="font-serif text-base font-semibold sm:text-lg">{{ pillar.bn }}</p>
                    <p class="mt-0.5 text-xs opacity-90">{{ pillar.en }}</p>
                </Link>
            </div>
        </section>

        <!-- Categories with Heritage Colour Accents -->
        <section v-if="categories.length > 0" class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
            <AlponaDivider />

            <div class="mt-6 flex items-end justify-between gap-4">
                <div>
                    <p class="text-brand-terracotta text-xs font-semibold">সংগ্রহ</p>
                    <h2 class="text-ink font-serif text-2xl font-semibold sm:text-3xl">
                        Shop by category
                    </h2>
                </div>
                <Link href="/shop" class="text-brand-green text-sm font-medium hover:underline">
                    View all
                </Link>
            </div>

            <div class="mt-10 grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6">
                <Link
                    v-for="cat in categories"
                    :key="cat.slug"
                    :href="`/category/${cat.slug}`"
                    :class="[
                        'group relative block transition-transform duration-200 ease-[cubic-bezier(0.23,1,0.32,1)] hover:z-10 hover:-translate-y-1.5 hover:rotate-0 active:scale-[0.98]',
                        categoryStyle(cat.slug).tilt,
                    ]"
                >
                    <!-- Washi / masking tape strip -->
                    <span
                        :class="[
                            'pointer-events-none absolute -top-2.5 left-1/2 z-20 h-5 w-16 -translate-x-1/2 opacity-90 shadow-xs transition-transform duration-200 group-hover:scale-105',
                            categoryStyle(cat.slug).tape,
                        ]"
                        aria-hidden="true"
                    />

                    <!-- Torn / handmade paper piece -->
                    <div
                        :class="[
                            'paper-piece flex h-full min-h-[168px] flex-col p-6 pt-8',
                            categoryStyle(cat.slug).paper,
                        ]"
                    >
                        <p
                            :class="[
                                'text-xs font-semibold tracking-wide',
                                categoryStyle(cat.slug).accent,
                            ]"
                        >
                            {{ categoryStyle(cat.slug).bn }}
                        </p>
                        <h3 class="text-ink mt-2 font-serif text-2xl leading-tight font-semibold">
                            {{ cat.name }}
                        </h3>
                        <p
                            v-if="cat.description"
                            class="mt-2.5 line-clamp-3 text-sm leading-relaxed text-stone-600"
                        >
                            {{ cat.description }}
                        </p>
                        <span
                            :class="[
                                'mt-auto pt-4 text-xs font-semibold underline decoration-dotted underline-offset-4',
                                categoryStyle(cat.slug).accent,
                            ]"
                        >
                            Browse collection
                        </span>
                    </div>
                </Link>
            </div>
        </section>

        <!-- Colourful Kalka / Paisley Cultural Feature Band -->
        <section class="bg-kalka-band border-brand-gold/50 border-y-2 py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div
                    class="grid grid-cols-1 items-center gap-8 rounded-2xl border border-[#E8C56E]/40 bg-[#1E104A]/88 p-6 shadow-xl backdrop-blur-[2px] sm:p-10 lg:grid-cols-12"
                >
                    <div class="lg:col-span-7">
                        <p class="text-sm font-semibold text-[#F2B705]">
                            বাংলা সাহিত্য ও সংস্কৃতির উষ্ণতা
                        </p>
                        <h2
                            class="mt-2 font-serif text-3xl font-semibold text-[#FFFDF8] sm:text-4xl"
                        >
                            Stories from Bengal, crafted goods from rural artisans
                        </h2>
                        <p
                            class="mt-3 max-w-2xl text-sm leading-relaxed text-[#F3E7D3] sm:text-base"
                        >
                            From collector’s editions of Humayun Ahmed and Rabindranath Tagore to
                            Jamalpur Nakshi Kantha throws and Srimangal teas — every piece carries
                            the warmth, colour, and craft of home.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3 lg:col-span-5 lg:justify-end">
                        <UiButton
                            href="/category/handicrafts"
                            class="!bg-[#F2B705] !text-[#1E104A] hover:!bg-[#FFD24C]"
                        >
                            Explore handicrafts
                        </UiButton>
                        <UiButton
                            href="/category/pantry"
                            variant="secondary"
                            class="!border-[#E8C56E]/70 !bg-[#FFFDF8]/10 !text-[#FFFDF8] hover:!bg-[#FFFDF8]/20"
                        >
                            বাংলার স্বাদ · Pantry
                        </UiButton>
                    </div>
                </div>
            </div>
        </section>

        <!-- Featured Combos (only shown when live combos exist) -->
        <section
            v-if="featuredCombos && featuredCombos.length > 0"
            class="mx-auto max-w-7xl px-4 pt-14 sm:px-6"
        >
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-brand-terracotta text-xs font-semibold">কম্বো অফার</p>
                    <h2 class="text-ink font-serif text-2xl font-semibold sm:text-3xl">
                        Curated Combo Deals
                    </h2>
                </div>
                <Link href="/combos" class="text-brand-green text-sm font-medium hover:underline">
                    View all combos
                </Link>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                <Link
                    v-for="combo in featuredCombos"
                    :key="combo.id"
                    href="/combos"
                    class="border-line bg-paper hover:border-brand-gold card-hover-lift flex flex-col overflow-hidden rounded-2xl border sm:flex-row"
                >
                    <div class="bg-sand relative aspect-[16/10] shrink-0 sm:aspect-auto sm:w-48">
                        <img
                            v-if="combo.image_url"
                            :src="combo.image_url"
                            :alt="combo.title"
                            width="384"
                            height="240"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center text-stone-400"
                        >
                            <Gift class="h-8 w-8" />
                        </div>
                        <span
                            v-if="combo.savings_percent > 0"
                            class="bg-brand-red absolute top-2.5 left-2.5 rounded-full px-2.5 py-0.5 text-xs font-bold text-white shadow"
                        >
                            -{{ combo.savings_percent }}%
                        </span>
                    </div>
                    <div class="flex flex-1 flex-col p-5">
                        <p class="text-brand-terracotta text-xs font-semibold">
                            {{ combo.items_count }} curated items
                        </p>
                        <h3 class="text-ink mt-1 font-serif text-xl font-semibold">
                            {{ combo.title }}
                        </h3>
                        <p
                            v-if="combo.description"
                            class="mt-1.5 line-clamp-2 text-sm text-stone-600"
                        >
                            {{ combo.description }}
                        </p>
                        <div class="mt-auto flex items-baseline gap-2 pt-3">
                            <span class="text-brand-green font-serif text-lg font-bold">
                                {{ formatPence(combo.combo_price_pence) }}
                            </span>
                            <span
                                v-if="combo.regular_total_pence > combo.combo_price_pence"
                                class="text-xs text-stone-400 line-through"
                            >
                                {{ formatPence(combo.regular_total_pence) }}
                            </span>
                        </div>
                    </div>
                </Link>
            </div>
        </section>

        <!-- Featured products -->
        <section v-if="featuredProducts.length > 0" class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-brand-gold text-xs font-semibold">নির্বাচিত সম্ভার</p>
                    <h2 class="text-ink font-serif text-2xl font-semibold sm:text-3xl">
                        Featured pieces
                    </h2>
                </div>
                <Link href="/shop" class="text-brand-green text-sm font-medium hover:underline">
                    Shop all
                </Link>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                <ProductCard
                    v-for="product in featuredProducts"
                    :key="product.id"
                    :product="product"
                />
            </div>

            <!-- UK Trust Strip -->
            <div
                class="border-line bg-paper mt-12 grid grid-cols-1 gap-4 rounded-2xl border p-6 sm:grid-cols-2 lg:grid-cols-4"
            >
                <div class="flex items-start gap-3">
                    <PackageCheck class="text-brand-green mt-0.5 h-5 w-5 shrink-0" />
                    <div>
                        <p class="text-ink text-sm font-semibold">Held in UK stock</p>
                        <p class="text-xs text-stone-600">Dispatched directly from London</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <Truck class="text-brand-green mt-0.5 h-5 w-5 shrink-0" />
                    <div>
                        <p class="text-ink text-sm font-semibold">
                            Free delivery over {{ freeShippingThreshold }}
                        </p>
                        <p class="text-xs text-stone-600">Royal Mail Tracked &amp; DPD UK</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <RotateCcw class="text-brand-green mt-0.5 h-5 w-5 shrink-0" />
                    <div>
                        <p class="text-ink text-sm font-semibold">30-day UK returns</p>
                        <p class="text-xs text-stone-600">Easy Consumer Contracts returns</p>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <ShieldCheck class="text-brand-green mt-0.5 h-5 w-5 shrink-0" />
                    <div>
                        <p class="text-ink text-sm font-semibold">Secure Stripe payments</p>
                        <p class="text-xs text-stone-600">VAT invoices included with orders</p>
                    </div>
                </div>
            </div>

            <div class="mt-12">
                <AlponaDivider />
            </div>
        </section>

        <!-- Dynamic CMS Homepage Sections (managed via /admin/homepage-sections) -->
        <template v-for="section in homepageSections ?? []" :key="section.id">
            <section
                v-if="section.type === 'promotional' || section.type === 'custom_content'"
                class="mx-auto max-w-7xl px-4 pb-12 sm:px-6"
            >
                <div class="border-line bg-paper rounded-2xl border p-6 text-center sm:p-10">
                    <p
                        v-if="section.config?.subtitle"
                        class="text-brand-terracotta text-xs font-semibold uppercase"
                    >
                        {{ section.config.subtitle }}
                    </p>
                    <h2
                        v-if="section.title"
                        class="text-ink mt-1 font-serif text-2xl font-semibold sm:text-3xl"
                    >
                        {{ section.title }}
                    </h2>
                    <p
                        v-if="section.config?.body"
                        class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-stone-600"
                    >
                        {{ section.config.body }}
                    </p>
                    <div v-if="section.config?.cta_label && section.config?.cta_url" class="mt-5">
                        <UiButton :href="section.config.cta_url">
                            {{ section.config.cta_label }}
                        </UiButton>
                    </div>
                </div>
            </section>
        </template>
    </StorefrontLayout>
</template>
