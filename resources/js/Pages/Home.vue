<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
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
</script>

<template>
    <StorefrontLayout>
        <Head title="Bangladeshi Craft, Clothing &amp; Books in the UK" />

        <!-- Hero -->
        <section class="border-line bg-paper border-b">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:py-20">
                <div class="max-w-2xl">
                    <UiBadge variant="gold">UK Boutique · Dispatched from London</UiBadge>
                    <h1
                        class="text-ink mt-4 font-serif text-4xl font-semibold tracking-tight sm:text-5xl"
                    >
                        {{
                            heroBanner?.title ??
                            'Bangladeshi heritage, curated for modern UK homes.'
                        }}
                    </h1>
                    <p class="mt-5 text-base leading-relaxed text-stone-600 sm:text-lg">
                        {{
                            heroBanner?.subtitle ??
                            'Discover handwoven Jamdani sarees, breathable cotton Panjabis, Bengali and English literature, terracotta crafts, and Sylheti teas — all held in UK stock.'
                        }}
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link :href="heroBanner?.cta_url ?? '/shop'">
                            <UiButton size="lg">
                                {{ heroBanner?.cta_label ?? 'Explore the catalogue' }}
                            </UiButton>
                        </Link>
                        <Link href="/category/books">
                            <UiButton variant="secondary" size="lg">Browse Bengali books</UiButton>
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- Categories -->
        <section v-if="categories.length > 0" class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-ink font-serif text-2xl font-semibold sm:text-3xl">
                    Shop by category
                </h2>
                <Link href="/shop" class="text-brand-green text-sm font-medium hover:underline">
                    View all
                </Link>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="cat in categories"
                    :key="cat.slug"
                    :href="`/category/${cat.slug}`"
                    class="border-line bg-paper hover:border-brand-green rounded-xl border p-5 transition-colors"
                >
                    <h3 class="text-ink font-serif text-lg font-semibold">{{ cat.name }}</h3>
                    <p v-if="cat.description" class="mt-1.5 line-clamp-2 text-sm text-stone-600">
                        {{ cat.description }}
                    </p>
                </Link>
            </div>
        </section>

        <!-- Featured products -->
        <section v-if="featuredProducts.length > 0" class="mx-auto max-w-7xl px-4 pb-16 sm:px-6">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-ink font-serif text-2xl font-semibold sm:text-3xl">
                    Featured pieces
                </h2>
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
        </section>
    </StorefrontLayout>
</template>
