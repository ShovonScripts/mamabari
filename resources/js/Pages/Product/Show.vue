<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Heart, ShieldCheck, Truck, RotateCcw } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiBreadcrumbs, { type BreadcrumbItem } from '@/Components/ui/UiBreadcrumbs.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiTextarea from '@/Components/ui/UiTextarea.vue';
import UiPriceTag from '@/Components/ui/UiPriceTag.vue';
import UiRating from '@/Components/ui/UiRating.vue';
import UiQuantityStepper from '@/Components/ui/UiQuantityStepper.vue';
import ProductCard from '@/Components/product/ProductCard.vue';
import type { ProductCardItem, ProductDetail, ProductVariantItem } from '@/types/catalogue';

interface ReviewItem {
    id: number;
    author: string;
    rating: number;
    title: string | null;
    body: string;
    verified_purchase: boolean;
    created_at: string | null;
}

const props = defineProps<{
    product: ProductDetail;
    reviews: ReviewItem[];
    relatedProducts: ProductCardItem[];
}>();

const page = usePage<{
    auth: { user: { id: number; name: string } | null };
    wishlistIds: number[];
}>();

const reviewForm = useForm({
    rating: 5,
    title: '',
    body: '',
});

function submitReview(): void {
    reviewForm.post(`/products/${props.product.slug}/reviews`, {
        preserveScroll: true,
        onSuccess: () => reviewForm.reset(),
    });
}
const isWishlisted = computed(() => (page.props.wishlistIds ?? []).includes(props.product.id));
const addingToBasket = ref(false);
const activeImageIndex = ref(0);
const quantity = ref(1);
const activeTab = ref<'description' | 'specs' | 'delivery' | 'size'>('description');

// Initialize selected attribute values from first active variant
const selectedAttrValues = ref<Record<number, number>>(
    (() => {
        const initial: Record<number, number> = {};
        if (props.product.variants.length > 0) {
            const first = props.product.variants[0];
            for (const attr of props.product.variant_attributes) {
                const match = attr.values.find((v) => first.attribute_value_ids.includes(v.id));
                if (match) {
                    initial[attr.attribute_id] = match.id;
                }
            }
        }
        return initial;
    })(),
);

const activeVariant = computed<ProductVariantItem | null>(() => {
    if (props.product.type !== 'variable' || props.product.variants.length === 0) {
        return null;
    }

    const chosenIds = Object.values(selectedAttrValues.value);
    return (
        props.product.variants.find((variant) =>
            chosenIds.every((id) => variant.attribute_value_ids.includes(id)),
        ) ?? null
    );
});

const displayPricePence = computed(
    () => activeVariant.value?.price_pence ?? props.product.base_price_pence,
);

const displayCompareAtPence = computed(
    () => activeVariant.value?.compare_at_price_pence ?? props.product.compare_at_price_pence,
);

const displaySku = computed(() => activeVariant.value?.sku ?? props.product.sku);

const availableStock = computed(() => {
    if (!props.product.track_inventory) {
        return 99;
    }
    if (props.product.type === 'variable') {
        return activeVariant.value?.stock_quantity ?? 0;
    }
    return props.product.stock_quantity;
});

const isInStock = computed(() => availableStock.value > 0);

const breadcrumbs = computed<BreadcrumbItem[]>(() => {
    const items: BreadcrumbItem[] = [{ label: 'Home', href: '/' }];
    if (props.product.category?.parent) {
        items.push({
            label: props.product.category.parent.name,
            href: `/category/${props.product.category.parent.slug}`,
        });
    }
    if (props.product.category) {
        items.push({
            label: props.product.category.name,
            href: `/category/${props.product.category.slug}`,
        });
    }
    items.push({ label: props.product.name });
    return items;
});

const jsonLdScript = computed(() => {
    const data = {
        '@context': 'https://schema.org',
        '@type': 'Product',
        name: props.product.name,
        sku: displaySku.value ?? undefined,
        description: props.product.short_description ?? undefined,
        brand: props.product.brand ? { '@type': 'Brand', name: props.product.brand } : undefined,
        image: props.product.images.map((img) => img.large),
        offers: {
            '@type': 'Offer',
            priceCurrency: 'GBP',
            price: (displayPricePence.value / 100).toFixed(2),
            availability: isInStock.value
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
        },
        ...(props.product.rating_count > 0
            ? {
                  aggregateRating: {
                      '@type': 'AggregateRating',
                      ratingValue: props.product.rating_average,
                      reviewCount: props.product.rating_count,
                  },
              }
            : {}),
    };

    return JSON.stringify(data);
});

function handleAddToBasket(): void {
    if (!isInStock.value) {
        return;
    }
    addingToBasket.value = true;
    router.post(
        '/basket/items',
        {
            product_id: props.product.id,
            variant_id: activeVariant.value?.id ?? null,
            quantity: quantity.value,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                addingToBasket.value = false;
            },
        },
    );
}

function toggleWishlist(): void {
    router.post(`/wishlist/${props.product.id}`, {}, { preserveScroll: true });
}
</script>

<template>
    <StorefrontLayout>
        <Head :title="product.meta_title">
            <meta
                v-if="product.meta_description"
                name="description"
                :content="product.meta_description"
            />
        </Head>

        <component :is="'script'" type="application/ld+json">{{ jsonLdScript }}</component>

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:py-12">
            <UiBreadcrumbs :items="breadcrumbs" />

            <div class="mt-6 grid grid-cols-1 gap-10 lg:grid-cols-12">
                <!-- Gallery -->
                <div class="lg:col-span-6">
                    <div
                        class="border-line bg-paper aspect-[4/5] overflow-hidden rounded-xl border"
                    >
                        <img
                            v-if="product.images[activeImageIndex]"
                            :src="product.images[activeImageIndex].large"
                            :alt="product.images[activeImageIndex].alt"
                            width="1200"
                            height="1500"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center text-sm text-stone-400"
                        >
                            No image available
                        </div>
                    </div>

                    <div v-if="product.images.length > 1" class="mt-3 flex gap-3 overflow-x-auto">
                        <button
                            v-for="(img, idx) in product.images"
                            :key="img.id"
                            type="button"
                            :class="[
                                'h-20 w-16 shrink-0 cursor-pointer overflow-hidden rounded-lg border-2',
                                idx === activeImageIndex ? 'border-brand-green' : 'border-line',
                            ]"
                            @click="activeImageIndex = idx"
                        >
                            <img
                                :src="img.thumb"
                                :alt="img.alt"
                                class="h-full w-full object-cover"
                            />
                        </button>
                    </div>
                </div>

                <!-- Product info -->
                <div class="lg:col-span-6">
                    <p
                        v-if="product.brand"
                        class="text-brand-gold text-xs font-semibold tracking-widest uppercase"
                    >
                        {{ product.brand }}
                    </p>

                    <h1 class="text-ink mt-2 font-serif text-3xl font-semibold sm:text-4xl">
                        {{ product.name }}
                    </h1>

                    <div class="mt-3 flex flex-wrap items-center gap-4">
                        <UiRating
                            v-if="product.rating_count > 0"
                            :rating="product.rating_average"
                            :count="product.rating_count"
                        />
                        <span v-if="displaySku" class="text-xs text-stone-600">
                            SKU: {{ displaySku }}
                        </span>
                    </div>

                    <div class="mt-5 flex items-baseline gap-3">
                        <UiPriceTag
                            :price-pence="displayPricePence"
                            :compare-at-pence="displayCompareAtPence"
                            size="lg"
                        />
                        <span class="text-xs text-stone-600">
                            {{
                                product.tax_rate_bps > 0
                                    ? `Incl. ${product.tax_rate_bps / 100}% UK VAT`
                                    : 'VAT zero-rated'
                            }}
                        </span>
                    </div>

                    <div class="mt-3">
                        <UiBadge v-if="!isInStock" variant="red">Out of stock</UiBadge>
                        <UiBadge
                            v-else-if="
                                product.track_inventory &&
                                availableStock <= product.low_stock_threshold
                            "
                            variant="gold"
                        >
                            Low stock · Only {{ availableStock }} left
                        </UiBadge>
                        <UiBadge v-else variant="green">In stock · Ready for UK dispatch</UiBadge>
                    </div>

                    <p
                        v-if="product.short_description"
                        class="mt-5 text-sm leading-relaxed text-stone-600"
                    >
                        {{ product.short_description }}
                    </p>

                    <!-- Variant Selectors -->
                    <div
                        v-if="product.variant_attributes.length > 0"
                        class="border-line mt-6 space-y-4 border-t pt-6"
                    >
                        <div v-for="attr in product.variant_attributes" :key="attr.attribute_id">
                            <p class="text-ink text-sm font-medium">{{ attr.name }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <button
                                    v-for="val in attr.values"
                                    :key="val.id"
                                    type="button"
                                    :class="[
                                        'inline-flex min-h-[40px] cursor-pointer items-center gap-2 rounded-lg border px-3.5 text-sm font-medium transition-colors',
                                        selectedAttrValues[attr.attribute_id] === val.id
                                            ? 'border-brand-green bg-brand-green text-white'
                                            : 'border-line bg-paper text-ink hover:bg-sand',
                                    ]"
                                    @click="selectedAttrValues[attr.attribute_id] = val.id"
                                >
                                    <span
                                        v-if="val.colour_hex"
                                        class="border-line h-3.5 w-3.5 rounded-full border"
                                        :style="{ backgroundColor: val.colour_hex }"
                                        aria-hidden="true"
                                    />
                                    {{ val.value }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <UiQuantityStepper
                            v-model="quantity"
                            :max="Math.max(1, availableStock)"
                            :disabled="!isInStock"
                        />
                        <UiButton
                            size="lg"
                            class="flex-1"
                            :disabled="!isInStock"
                            :loading="addingToBasket"
                            @click="handleAddToBasket"
                        >
                            {{ isInStock ? 'Add to basket' : 'Out of stock' }}
                        </UiButton>
                        <UiButton
                            variant="secondary"
                            size="lg"
                            :aria-label="isWishlisted ? 'Remove from wishlist' : 'Add to wishlist'"
                            @click="toggleWishlist"
                        >
                            <Heart
                                class="h-5 w-5"
                                :class="isWishlisted ? 'fill-brand-red text-brand-red' : ''"
                            />
                        </UiButton>
                    </div>

                    <!-- UK trust notes -->
                    <div
                        class="border-line bg-paper mt-8 grid grid-cols-1 gap-3 rounded-xl border p-4 sm:grid-cols-3"
                    >
                        <div class="flex items-center gap-2.5 text-xs">
                            <Truck class="text-brand-green h-4 w-4 shrink-0" />
                            <span>Free UK delivery over £60</span>
                        </div>
                        <div class="flex items-center gap-2.5 text-xs">
                            <RotateCcw class="text-brand-green h-4 w-4 shrink-0" />
                            <span>30-day UK returns</span>
                        </div>
                        <div class="flex items-center gap-2.5 text-xs">
                            <ShieldCheck class="text-brand-green h-4 w-4 shrink-0" />
                            <span>Secure Stripe checkout</span>
                        </div>
                    </div>

                    <!-- Details Tabs -->
                    <div class="mt-8">
                        <div class="border-line flex gap-6 border-b text-sm font-medium">
                            <button
                                type="button"
                                :class="[
                                    'cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'description'
                                        ? 'border-brand-green text-brand-green'
                                        : 'border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'description'"
                            >
                                Description
                            </button>
                            <button
                                v-if="product.specs.length > 0"
                                type="button"
                                :class="[
                                    'cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'specs'
                                        ? 'border-brand-green text-brand-green'
                                        : 'border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'specs'"
                            >
                                Specifications
                            </button>
                            <button
                                v-if="product.size_guide"
                                type="button"
                                :class="[
                                    'cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'size'
                                        ? 'border-brand-green text-brand-green'
                                        : 'border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'size'"
                            >
                                Size guide
                            </button>
                            <button
                                type="button"
                                :class="[
                                    'cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'delivery'
                                        ? 'border-brand-green text-brand-green'
                                        : 'border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'delivery'"
                            >
                                Delivery &amp; Returns
                            </button>
                        </div>

                        <div class="mt-4 text-sm leading-relaxed text-stone-600">
                            <!-- eslint-disable-next-line vue/no-v-html -->
                            <div
                                v-if="activeTab === 'description'"
                                v-html="product.description ?? ''"
                            />

                            <dl v-else-if="activeTab === 'specs'" class="divide-line divide-y">
                                <div
                                    v-for="spec in product.specs"
                                    :key="spec.name"
                                    class="flex justify-between py-2.5"
                                >
                                    <dt class="text-ink font-medium">{{ spec.name }}</dt>
                                    <dd>{{ spec.value }}</dd>
                                </div>
                            </dl>

                            <!-- eslint-disable-next-line vue/no-v-html -->
                            <div
                                v-else-if="activeTab === 'size' && product.size_guide"
                                v-html="product.size_guide.content"
                            />

                            <div v-else-if="activeTab === 'delivery'" class="space-y-2">
                                <p>
                                    Dispatched from our London warehouse within 1–2 working days via
                                    Royal Mail Tracked or DPD.
                                </p>
                                <p>
                                    Free standard UK delivery on orders over £60. Unused items may
                                    be returned within 30 days under UK consumer regulations.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Reviews -->
            <section class="border-line mt-16 border-t pt-12">
                <div class="grid grid-cols-1 gap-10 lg:grid-cols-12">
                    <div class="lg:col-span-7">
                        <h2 class="text-ink font-serif text-2xl font-semibold">
                            Customer reviews ({{ reviews.length }})
                        </h2>

                        <div v-if="reviews.length > 0" class="mt-6 space-y-5">
                            <article
                                v-for="review in reviews"
                                :key="review.id"
                                class="border-line bg-paper rounded-xl border p-5"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <UiRating :rating="review.rating" />
                                        <UiBadge v-if="review.verified_purchase" variant="green">
                                            Verified purchase
                                        </UiBadge>
                                    </div>
                                    <span class="text-xs text-stone-600">
                                        {{ review.author }} · {{ review.created_at }}
                                    </span>
                                </div>
                                <h3 v-if="review.title" class="text-ink mt-2 text-sm font-semibold">
                                    {{ review.title }}
                                </h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-stone-600">
                                    {{ review.body }}
                                </p>
                            </article>
                        </div>
                        <p v-else class="mt-4 text-sm text-stone-600">
                            No reviews yet. Be the first to share your thoughts.
                        </p>
                    </div>

                    <div class="lg:col-span-5">
                        <div class="border-line bg-paper rounded-xl border p-6">
                            <h3 class="text-ink font-serif text-lg font-semibold">
                                Write a review
                            </h3>
                            <form
                                v-if="page.props.auth.user"
                                class="mt-4 space-y-4"
                                @submit.prevent="submitReview"
                            >
                                <div>
                                    <label class="text-ink mb-1.5 block text-sm font-medium">
                                        Rating
                                    </label>
                                    <div class="flex gap-2">
                                        <button
                                            v-for="star in 5"
                                            :key="star"
                                            type="button"
                                            :class="[
                                                'h-10 w-10 cursor-pointer rounded-lg border text-sm font-semibold',
                                                reviewForm.rating >= star
                                                    ? 'border-brand-gold bg-brand-gold-soft text-brand-gold'
                                                    : 'border-line text-stone-400',
                                            ]"
                                            @click="reviewForm.rating = star"
                                        >
                                            {{ star }}★
                                        </button>
                                    </div>
                                </div>
                                <UiInput
                                    v-model="reviewForm.title"
                                    label="Headline (optional)"
                                    :error="reviewForm.errors.title"
                                />
                                <UiTextarea
                                    v-model="reviewForm.body"
                                    label="Your review"
                                    :rows="3"
                                    required
                                    :error="reviewForm.errors.body"
                                />
                                <UiButton type="submit" :loading="reviewForm.processing">
                                    Submit review
                                </UiButton>
                            </form>
                            <p v-else class="mt-3 text-sm text-stone-600">
                                Please
                                <Link href="/login" class="text-brand-green font-medium underline">
                                    sign in
                                </Link>
                                to leave a review.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Related products -->
            <section v-if="relatedProducts.length > 0" class="mt-16">
                <h2 class="text-ink font-serif text-2xl font-semibold">You may also like</h2>
                <div class="mt-6 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    <ProductCard
                        v-for="related in relatedProducts"
                        :key="related.id"
                        :product="related"
                    />
                </div>
            </section>
        </div>
    </StorefrontLayout>
</template>
