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

        <!-- Bespoke Nakshi Kantha Hero Band -->
        <section class="bg-alpona-hero border-brand-gold/60 relative overflow-hidden border-b-2">
            <div class="relative z-10 mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:py-20">
                <div
                    class="max-w-2xl rounded-2xl border border-[#E8C56E]/45 bg-[#1E104A]/85 p-7 shadow-2xl backdrop-blur-[2px] sm:p-10"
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
                        <Link :href="heroBanner?.cta_url ?? '/shop'">
                            <UiButton
                                size="lg"
                                class="!bg-[#F2B705] !text-[#1E104A] hover:!bg-[#FFD24C]"
                            >
                                {{ heroBanner?.cta_label ?? 'Explore the catalogue' }}
                            </UiButton>
                        </Link>
                        <Link href="/category/books">
                            <UiButton
                                variant="secondary"
                                size="lg"
                                class="!border-[#E8C56E]/70 !bg-[#FFFDF8]/10 !text-[#FFFDF8] hover:!bg-[#FFFDF8]/20"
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

        <!-- Colourful Kalka / Paisley Cultural Feature Band -->
        <section class="bg-kalka-band border-brand-gold/50 border-y-2 py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <div
                    class="grid grid-cols-1 items-center gap-8 rounded-2xl border border-[#E8C56E]/40 bg-[#1E104A]/85 p-7 shadow-xl backdrop-blur-[2px] sm:p-10 lg:grid-cols-12"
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
                        <Link href="/category/handicrafts">
                            <UiButton class="!bg-[#D92B82] !text-white hover:!bg-[#B9226E]">
                                Explore handicrafts
                            </UiButton>
                        </Link>
                        <Link href="/category/pantry">
                            <UiButton
                                variant="secondary"
                                class="!border-[#F2B705] !bg-transparent !text-[#F2B705] hover:!bg-[#F2B705]/15"
                            >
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
