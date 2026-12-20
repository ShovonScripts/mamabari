<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import AlponaDivider from '@/Components/ui/AlponaDivider.vue';
import ProductCard from '@/Components/product/ProductCard.vue';
import type { CategorySummary, ProductCardItem } from '@/types/catalogue';

defineProps<{
    heroBanner?: {
        title: string;
        subtitle: string | null;
        cta_label: string | null;
        cta_url: string | null;
    } | null;
    categories: CategorySummary[];
    featuredProducts: ProductCardItem[];
}>();

const culturalPillars = [
    {
        bn: 'ঢাকাই জামদানি',
        en: 'Handwoven Textiles',
        color: 'bg-brand-green-soft text-brand-green border-brand-green/25',
    },
    {
        bn: 'বাংলা সাহিত্য',
        en: 'Bengali & English Books',
        color: 'bg-brand-indigo-soft text-brand-indigo border-brand-indigo/25',
    },
    {
        bn: 'নকশী কাঁথা',
        en: 'Folk Handicrafts',
        color: 'bg-brand-terracotta-soft text-brand-terracotta border-brand-terracotta/25',
    },
    {
        bn: 'বাংলার স্বাদ',
        en: 'Sylheti Tea & Pantry',
        color: 'bg-brand-gold-soft text-[#8B6116] border-brand-gold/35',
    },
];

function categoryStyle(slug: string): { card: string; accent: string; bn: string } {
    switch (slug) {
        case 'clothing':
            return {
                card: 'bg-gradient-to-br from-[#0B5D3B]/10 via-paper to-[#DFC7A3]/40 border-[#0B5D3B]/30 hover:border-[#0B5D3B]',
                accent: 'text-brand-green',
                bn: 'পোশাক ও শাড়ি',
            };
        case 'books':
            return {
                card: 'bg-gradient-to-br from-[#1B365D]/12 via-paper to-[#E7EDF5]/70 border-[#1B365D]/30 hover:border-[#1B365D]',
                accent: 'text-brand-indigo',
                bn: 'বাংলা ও ইংরেজি বই',
            };
        case 'handicrafts':
            return {
                card: 'bg-gradient-to-br from-[#A84A2C]/12 via-paper to-[#F3E7D3]/70 border-[#A84A2C]/30 hover:border-[#A84A2C]',
                accent: 'text-brand-terracotta',
                bn: 'কারু ও হস্তশিল্প',
            };
        case 'pantry':
            return {
                card: 'bg-gradient-to-br from-[#C9932B]/16 via-paper to-[#FAF1DB]/80 border-[#C9932B]/40 hover:border-[#C9932B]',
                accent: 'text-[#8B6116]',
                bn: 'বাংলার স্বাদ ও চা',
            };
        default:
            return {
                card: 'bg-paper border-line hover:border-brand-gold',
                accent: 'text-brand-green',
                bn: 'সংগ্রহ',
            };
    }
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Bangladeshi Craft, Literature &amp; Clothing in the UK" />

        <!-- Festive Alpona Hero Band -->
        <section class="bg-alpona-hero relative overflow-hidden text-[#FFFDF8]">
            <!-- Large symmetrical Alpona Mandala SVG background motif -->
            <svg
                class="pointer-events-none absolute -top-24 -right-24 h-[460px] w-[460px] opacity-20 sm:h-[580px] sm:w-[580px]"
                viewBox="0 0 400 400"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true"
            >
                <circle
                    cx="200"
                    cy="200"
                    r="185"
                    stroke="#E8C56E"
                    stroke-width="1.5"
                    stroke-dasharray="6 6"
                />
                <circle cx="200" cy="200" r="150" stroke="#FFFDF8" stroke-width="1.5" />
                <circle cx="200" cy="200" r="110" stroke="#E8C56E" stroke-width="1.5" />
                <circle cx="200" cy="200" r="65" stroke="#FFFDF8" stroke-width="1.5" />
                <g v-for="n in 12" :key="n" :transform="`rotate(${(n - 1) * 30} 200 200)`">
                    <path
                        d="M200 22 C214 58, 224 72, 200 105 C176 72, 186 58, 200 22 Z"
                        stroke="#E8C56E"
                        stroke-width="1.4"
                        fill="#E8C56E"
                        fill-opacity="0.14"
                    />
                    <path
                        d="M200 95 C210 120, 214 132, 200 155 C186 132, 190 120, 200 95 Z"
                        stroke="#FFFDF8"
                        stroke-width="1.1"
                    />
                    <circle cx="200" cy="14" r="3.5" fill="#E8C56E" />
                </g>
            </svg>

            <!-- Soft bottom corner flourish -->
            <svg
                class="pointer-events-none absolute -bottom-16 -left-16 h-64 w-64 opacity-15"
                viewBox="0 0 200 200"
                fill="none"
                aria-hidden="true"
            >
                <circle cx="100" cy="100" r="88" stroke="#E8C56E" stroke-width="2" />
                <circle
                    cx="100"
                    cy="100"
                    r="56"
                    stroke="#FFFDF8"
                    stroke-width="1.5"
                    stroke-dasharray="4 4"
                />
            </svg>

            <div class="relative z-10 mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-24">
                <div class="max-w-2xl">
                    <p class="text-brand-gold-light text-sm font-medium tracking-wide">
                        বাংলার ঐতিহ্য, সাহিত্য ও আলপনার রঙ · UK Boutique
                    </p>
                    <h1
                        class="mt-3 font-serif text-4xl font-semibold tracking-tight text-[#FFFDF8] sm:text-5xl lg:text-6xl"
                    >
                        {{
                            heroBanner?.title ??
                            'Bangladeshi heritage, curated for modern UK homes.'
                        }}
                    </h1>
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-[#F3E7D3] sm:text-lg">
                        {{
                            heroBanner?.subtitle ??
                            'Discover handwoven Jamdani sarees, breathable cotton Panjabis, Bengali and English literature, terracotta crafts, and Sylheti teas — all held in UK stock.'
                        }}
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link :href="heroBanner?.cta_url ?? '/shop'">
                            <UiButton
                                size="lg"
                                class="!bg-[#C9932B] !text-[#1C1917] hover:!bg-[#E8C56E]"
                            >
                                {{ heroBanner?.cta_label ?? 'Explore the catalogue' }}
                            </UiButton>
                        </Link>
                        <Link href="/category/books">
                            <UiButton
                                variant="secondary"
                                size="lg"
                                class="!border-[#E8C56E]/70 !bg-transparent !text-[#FFFDF8] hover:!bg-white/10"
                            >
                                বাংলা সাহিত্য · Books
                            </UiButton>
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- Colourful Cultural Pillars Strip -->
        <section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div
                    v-for="pillar in culturalPillars"
                    :key="pillar.bn"
                    :class="['rounded-xl border px-4 py-3 text-center shadow-2xs', pillar.color]"
                >
                    <p class="font-serif text-base font-semibold sm:text-lg">{{ pillar.bn }}</p>
                    <p class="mt-0.5 text-xs opacity-85">{{ pillar.en }}</p>
                </div>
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

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="cat in categories"
                    :key="cat.slug"
                    :href="`/category/${cat.slug}`"
                    :class="[
                        'rounded-2xl border p-6 shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md',
                        categoryStyle(cat.slug).card,
                    ]"
                >
                    <p :class="['text-xs font-semibold', categoryStyle(cat.slug).accent]">
                        {{ categoryStyle(cat.slug).bn }}
                    </p>
                    <h3 class="text-ink mt-1.5 font-serif text-xl font-semibold">{{ cat.name }}</h3>
                    <p v-if="cat.description" class="mt-2 line-clamp-2 text-sm text-stone-600">
                        {{ cat.description }}
                    </p>
                </Link>
            </div>
        </section>

        <!-- Warm Nougat & Terracotta Literary Feature Band -->
        <section class="bg-nougat-band border-brand-gold/30 border-y py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">
                    <div class="lg:col-span-7">
                        <p class="text-brand-red text-sm font-semibold">
                            বাংলা সাহিত্য ও সংস্কৃতির উষ্ণতা
                        </p>
                        <h2 class="text-ink mt-2 font-serif text-3xl font-semibold sm:text-4xl">
                            Stories from Bengal, crafted goods from rural artisans
                        </h2>
                        <p
                            class="mt-3 max-w-2xl text-sm leading-relaxed text-stone-600 sm:text-base"
                        >
                            From collector’s editions of Humayun Ahmed and Rabindranath Tagore to
                            Jamalpur Nakshi Kantha throws and Srimangal teas — every piece carries
                            the warmth, colour, and craft of home.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3 lg:col-span-5 lg:justify-end">
                        <Link href="/category/handicrafts">
                            <UiButton class="!bg-brand-terracotta hover:!bg-[#8A3B22]">
                                Explore handicrafts
                            </UiButton>
                        </Link>
                        <Link href="/category/pantry">
                            <UiButton variant="secondary" class="!border-brand-gold/60 !bg-paper">
                                বাংলার স্বাদ · Pantry
                            </UiButton>
                        </Link>
                    </div>
                </div>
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

            <div class="mt-12">
                <AlponaDivider />
            </div>
        </section>
    </StorefrontLayout>
</template>
