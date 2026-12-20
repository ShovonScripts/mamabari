<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import ProductCard from '@/Components/product/ProductCard.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';
import type { ProductCardItem } from '@/types/catalogue';

defineProps<{
    products: ProductCardItem[];
}>();
</script>

<template>
    <StorefrontLayout>
        <Head title="Your Wishlist" />

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <h1 class="text-ink font-serif text-3xl font-semibold">Your Wishlist</h1>

            <div
                v-if="products.length > 0"
                class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4"
            >
                <ProductCard v-for="product in products" :key="product.id" :product="product" />
            </div>

            <UiEmptyState
                v-else
                class="mt-8"
                title="Your wishlist is empty"
                description="Tap the heart icon on any piece you love to save it for later."
                cta-label="Browse catalogue"
                cta-href="/shop"
            >
                <template #icon>
                    <Heart class="h-7 w-7" />
                </template>
            </UiEmptyState>
        </div>
    </StorefrontLayout>
</template>
