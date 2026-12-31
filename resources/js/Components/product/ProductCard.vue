<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Heart, ImageOff, ShoppingBag } from 'lucide-vue-next';
import type { ProductCardItem } from '@/types/catalogue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiPriceTag from '@/Components/ui/UiPriceTag.vue';
import UiRating from '@/Components/ui/UiRating.vue';
import { useToast } from '@/Composables/useToast';

const props = defineProps<{
    product: ProductCardItem;
}>();

const page = usePage<{
    auth: { user: { id: number; name: string } | null };
    wishlistIds: number[];
}>();
const toast = useToast();

const serverWishlisted = computed(() => (page.props.wishlistIds ?? []).includes(props.product.id));
const optimisticWishlisted = ref<boolean | null>(null);
const wishlistBusy = ref(false);
const isWishlisted = computed(() => optimisticWishlisted.value ?? serverWishlisted.value);
const adding = ref(false);
const imageFailed = ref(false);
const hoverImageFailed = ref(false);

watch(serverWishlisted, () => {
    optimisticWishlisted.value = null;
});

function toggleWishlist(): void {
    if (!page.props.auth.user) {
        toast.info('Please sign in to save items to your wishlist.');
        router.visit('/login');
        return;
    }

    if (wishlistBusy.value) {
        return;
    }

    const previous = isWishlisted.value;
    optimisticWishlisted.value = !previous;
    wishlistBusy.value = true;

    router.post(
        `/wishlist/${props.product.id}`,
        {},
        {
            preserveScroll: true,
            onError: () => {
                optimisticWishlisted.value = previous;
                toast.error('Could not update your wishlist. Please try again.');
            },
            onFinish: () => {
                wishlistBusy.value = false;
            },
        },
    );
}

function quickAdd(): void {
    if (!props.product.in_stock || props.product.type !== 'simple') {
        return;
    }

    adding.value = true;
    router.post(
        '/basket/items',
        {
            product_id: props.product.id,
            quantity: 1,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                adding.value = false;
            },
        },
    );
}
</script>

<template>
    <article
        class="border-line bg-paper hover:border-brand-gold card-hover-lift group flex flex-col overflow-hidden rounded-2xl border shadow-2xs"
    >
        <Link
            :href="`/product/${product.slug}`"
            class="bg-sand relative block aspect-[4/5] overflow-hidden"
        >
            <img
                v-if="product.image_url && !imageFailed"
                :src="product.image_url"
                :alt="product.name"
                width="600"
                height="750"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition-transform duration-300 ease-[cubic-bezier(0.23,1,0.32,1)] group-hover:scale-[1.03]"
                @error="imageFailed = true"
            />
            <img
                v-if="product.hover_image_url && !hoverImageFailed && !imageFailed"
                :src="product.hover_image_url"
                :alt="`${product.name} alternate view`"
                width="600"
                height="750"
                loading="lazy"
                decoding="async"
                class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-300 group-hover:opacity-100"
                @error="hoverImageFailed = true"
            />
            <div
                v-if="!product.image_url || imageFailed"
                class="flex h-full w-full flex-col items-center justify-center gap-2 px-4 text-center text-stone-400"
            >
                <ImageOff class="h-7 w-7 opacity-60" aria-hidden="true" />
                <span class="line-clamp-2 text-xs font-medium text-stone-500">
                    {{ product.name }}
                </span>
            </div>

            <!-- Badges -->
            <div class="absolute top-3 left-3 flex flex-col gap-1.5">
                <UiBadge v-if="product.discount_percent" variant="red" class="shadow-2xs">
                    -{{ product.discount_percent }}%
                </UiBadge>
                <UiBadge v-if="!product.in_stock" variant="neutral" class="shadow-2xs">
                    Out of stock
                </UiBadge>
                <UiBadge v-else-if="product.is_low_stock" variant="gold" class="shadow-2xs">
                    Low stock
                </UiBadge>
                <UiBadge v-else-if="product.is_new" variant="green" class="shadow-2xs">New</UiBadge>
            </div>

            <button
                type="button"
                :disabled="wishlistBusy"
                :aria-pressed="isWishlisted"
                class="bg-paper/95 text-ink hover:text-brand-red border-line/80 absolute top-2.5 right-2.5 inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full border shadow-sm transition-[color,transform,background-color] duration-150 active:scale-[0.94] disabled:opacity-70"
                :aria-label="isWishlisted ? 'Remove from wishlist' : 'Save to wishlist'"
                @click.prevent="toggleWishlist"
            >
                <Heart
                    class="h-4 w-4"
                    :class="isWishlisted ? 'fill-brand-red text-brand-red' : ''"
                />
            </button>
        </Link>

        <div class="flex flex-1 flex-col p-3.5 sm:p-4">
            <Link
                v-if="product.category"
                :href="`/category/${product.category.slug}`"
                class="text-brand-terracotta hover:text-brand-green text-xs font-medium tracking-wide transition-colors"
            >
                {{ product.category.name }}
            </Link>

            <Link
                :href="`/product/${product.slug}`"
                class="text-ink hover:text-brand-green mt-1 line-clamp-2 font-serif text-sm leading-snug font-semibold transition-colors sm:text-base"
            >
                {{ product.name }}
            </Link>

            <div class="mt-2 min-h-[18px]">
                <UiRating
                    v-if="product.rating_count > 0"
                    :rating="product.rating_average"
                    :count="product.rating_count"
                />
            </div>

            <div
                class="border-line/70 mt-auto flex items-center justify-between gap-2 border-t pt-3"
            >
                <UiPriceTag
                    :price-pence="product.base_price_pence"
                    :compare-at-pence="product.compare_at_price_pence"
                />

                <button
                    v-if="product.in_stock && product.type === 'simple'"
                    type="button"
                    :disabled="adding"
                    class="bg-brand-green hover:bg-brand-green-dark inline-flex min-h-[38px] cursor-pointer items-center gap-1.5 rounded-lg px-3 text-xs font-semibold text-white transition-[background-color,transform,opacity] duration-150 active:scale-[0.96] disabled:opacity-50"
                    :aria-label="`Add ${product.name} to basket`"
                    @click="quickAdd"
                >
                    <ShoppingBag class="h-3.5 w-3.5" />
                    <span>{{ adding ? 'Adding...' : 'Add' }}</span>
                </button>
                <Link
                    v-else-if="product.in_stock"
                    :href="`/product/${product.slug}`"
                    class="border-brand-indigo/30 bg-brand-indigo-soft text-brand-indigo hover:bg-brand-indigo inline-flex min-h-[38px] items-center rounded-lg border px-3 text-xs font-semibold transition-[background-color,color,transform] duration-150 hover:text-white active:scale-[0.96]"
                >
                    Options
                </Link>
            </div>
        </div>
    </article>
</template>
