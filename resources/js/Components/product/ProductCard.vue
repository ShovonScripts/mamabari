<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import type { ProductCardItem } from '@/types/catalogue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiPriceTag from '@/Components/ui/UiPriceTag.vue';
import UiRating from '@/Components/ui/UiRating.vue';

const props = defineProps<{
    product: ProductCardItem;
}>();

const page = usePage<{ wishlistIds: number[] }>();
const isWishlisted = computed(() => (page.props.wishlistIds ?? []).includes(props.product.id));

function toggleWishlist(): void {
    router.post(`/wishlist/${props.product.id}`, {}, { preserveScroll: true });
}
</script>

<template>
    <article
        class="border-line bg-paper group flex flex-col overflow-hidden rounded-xl border transition-shadow duration-200 hover:shadow-md"
    >
        <Link
            :href="`/product/${product.slug}`"
            class="bg-sand relative block aspect-[4/5] overflow-hidden"
        >
            <img
                v-if="product.image_url"
                :src="product.image_url"
                :alt="product.name"
                width="600"
                height="750"
                loading="lazy"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
            />
            <img
                v-if="product.hover_image_url"
                :src="product.hover_image_url"
                :alt="`${product.name} alternate view`"
                width="600"
                height="750"
                loading="lazy"
                class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-300 group-hover:opacity-100"
            />
            <div
                v-if="!product.image_url"
                class="flex h-full w-full items-center justify-center text-sm text-stone-400"
            >
                No image
            </div>

            <!-- Badges -->
            <div class="absolute top-2.5 left-2.5 flex flex-col gap-1.5">
                <UiBadge v-if="product.discount_percent" variant="red">
                    -{{ product.discount_percent }}%
                </UiBadge>
                <UiBadge v-if="!product.in_stock" variant="neutral">Out of stock</UiBadge>
                <UiBadge v-else-if="product.is_low_stock" variant="gold">Low stock</UiBadge>
                <UiBadge v-else-if="product.is_new" variant="green">New</UiBadge>
            </div>

            <button
                type="button"
                class="bg-paper/90 text-ink hover:text-brand-red absolute top-2.5 right-2.5 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full shadow-xs transition-colors"
                :aria-label="isWishlisted ? 'Remove from wishlist' : 'Save to wishlist'"
                @click.prevent="toggleWishlist"
            >
                <Heart
                    class="h-4 w-4"
                    :class="isWishlisted ? 'fill-brand-red text-brand-red' : ''"
                />
            </button>
        </Link>

        <div class="flex flex-1 flex-col p-4">
            <Link
                v-if="product.category"
                :href="`/category/${product.category.slug}`"
                class="hover:text-brand-green text-xs font-medium tracking-wide text-stone-600 uppercase"
            >
                {{ product.category.name }}
            </Link>

            <Link
                :href="`/product/${product.slug}`"
                class="text-ink hover:text-brand-green mt-1 line-clamp-2 font-serif text-base leading-snug font-semibold"
            >
                {{ product.name }}
            </Link>

            <div class="mt-2">
                <UiRating
                    v-if="product.rating_count > 0"
                    :rating="product.rating_average"
                    :count="product.rating_count"
                />
            </div>

            <div class="mt-auto pt-3">
                <UiPriceTag
                    :price-pence="product.base_price_pence"
                    :compare-at-pence="product.compare_at_price_pence"
                />
            </div>
        </div>
    </article>
</template>
