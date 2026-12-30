<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Heart,
    ImageOff,
    RotateCcw,
    ShieldCheck,
    Truck,
    ZoomIn,
} from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiBreadcrumbs, { type BreadcrumbItem } from '@/Components/ui/UiBreadcrumbs.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiModal from '@/Components/ui/UiModal.vue';
import UiTextarea from '@/Components/ui/UiTextarea.vue';
import UiPriceTag from '@/Components/ui/UiPriceTag.vue';
import UiRating from '@/Components/ui/UiRating.vue';
import UiQuantityStepper from '@/Components/ui/UiQuantityStepper.vue';
import ProductCard from '@/Components/product/ProductCard.vue';
import { formatPence } from '@/Composables/useFormatPrice';
import { useToast } from '@/Composables/useToast';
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
    store?: { free_shipping_threshold_pence?: number };
}>();

const toast = useToast();
const freeShippingThreshold = computed(() =>
    formatPence(page.props.store?.free_shipping_threshold_pence ?? 6000),
);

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
const imageErrorMap = ref<Record<number, boolean>>({});
const lightboxOpen = ref(false);
const quantity = ref(1);
const activeTab = ref<'description' | 'specs' | 'delivery' | 'size'>('description');
const mainCtaRef = ref<HTMLElement | null>(null);
const showStickyBar = ref(false);

// Initialize selected attribute values from first in-stock (or first active) variant
const selectedAttrValues = ref<Record<number, number>>(
    (() => {
        const initial: Record<number, number> = {};
        if (props.product.variants.length > 0) {
            const first =
                props.product.variants.find((v) => v.stock_quantity > 0) ??
                props.product.variants[0];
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

const isUnavailableCombination = computed(
    () =>
        props.product.type === 'variable' &&
        props.product.variants.length > 0 &&
        activeVariant.value === null,
);

function isValueAvailable(attributeId: number, valueId: number): boolean {
    if (!props.product.track_inventory) {
        return props.product.variants.some((v) => v.attribute_value_ids.includes(valueId));
    }

    return props.product.variants.some((variant) => {
        if (!variant.attribute_value_ids.includes(valueId) || variant.stock_quantity <= 0) {
            return false;
        }
        return Object.entries(selectedAttrValues.value).every(([otherAttrId, otherValId]) => {
            if (Number(otherAttrId) === attributeId) return true;
            return variant.attribute_value_ids.includes(otherValId);
        });
    });
}

const displayPricePence = computed(
    () => activeVariant.value?.price_pence ?? props.product.base_price_pence,
);

const displayCompareAtPence = computed(
    () => activeVariant.value?.compare_at_price_pence ?? props.product.compare_at_price_pence,
);

const displaySku = computed(() => activeVariant.value?.sku ?? props.product.sku);

const availableStock = computed(() => {
    if (props.product.type === 'variable') {
        if (activeVariant.value === null) return 0;
        return props.product.track_inventory ? activeVariant.value.stock_quantity : 99;
    }
    if (!props.product.track_inventory) {
        return 99;
    }
    return props.product.stock_quantity;
});

const isInStock = computed(() => availableStock.value > 0);

watch(availableStock, (stock) => {
    if (stock > 0 && quantity.value > stock) {
        quantity.value = stock;
    }
});

const currentImage = computed(() => props.product.images[activeImageIndex.value] ?? null);
const currentImageBroken = computed(() =>
    currentImage.value ? Boolean(imageErrorMap.value[currentImage.value.id]) : true,
);

function nextImage(): void {
    if (props.product.images.length <= 1) return;
    activeImageIndex.value = (activeImageIndex.value + 1) % props.product.images.length;
}

function prevImage(): void {
    if (props.product.images.length <= 1) return;
    activeImageIndex.value =
        (activeImageIndex.value - 1 + props.product.images.length) % props.product.images.length;
}

function handleGalleryKey(event: KeyboardEvent): void {
    if (!lightboxOpen.value) return;
    if (event.key === 'ArrowRight') nextImage();
    if (event.key === 'ArrowLeft') prevImage();
}

let observer: IntersectionObserver | null = null;
onMounted(() => {
    window.addEventListener('keydown', handleGalleryKey);
    if (typeof IntersectionObserver !== 'undefined' && mainCtaRef.value) {
        observer = new IntersectionObserver(
            (entries) => {
                const entry = entries[0];
                showStickyBar.value = !entry.isIntersecting && entry.boundingClientRect.top < 0;
            },
            { threshold: 0 },
        );
        observer.observe(mainCtaRef.value);
    }
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleGalleryKey);
    if (observer) observer.disconnect();
});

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
    if (!isInStock.value || isUnavailableCombination.value) {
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
    if (!page.props.auth.user) {
        toast.info('Please sign in to save items to your wishlist.');
        router.visit('/login');
        return;
    }
    router.post(`/wishlist/${props.product.id}`, {}, { preserveScroll: true });
}
</script>

<template>
    <StorefrontLayout>
        <Head :title="product.meta_title">
            <meta
                v-if="product.meta_description"
                head-key="description"
                name="description"
                :content="product.meta_description"
            />
        </Head>

        <component :is="'script'" type="application/ld+json">{{ jsonLdScript }}</component>

        <div class="mx-auto max-w-7xl px-4 py-6 pb-24 sm:px-6 sm:py-8 lg:py-12 lg:pb-12">
            <UiBreadcrumbs :items="breadcrumbs" />

            <div class="mt-5 grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-10">
                <!-- Gallery (sticky on desktop, capped height on mobile so title/price/CTA appear sooner) -->
                <div class="lg:col-span-6">
                    <div class="lg:sticky lg:top-24">
                        <div
                            class="border-line bg-paper group relative aspect-[4/5] max-h-[430px] w-full overflow-hidden rounded-2xl border sm:max-h-none"
                        >
                            <Transition
                                mode="out-in"
                                enter-active-class="transition-opacity duration-200 ease-out"
                                enter-from-class="opacity-0"
                                enter-to-class="opacity-100"
                                leave-active-class="transition-opacity duration-150 ease-out"
                                leave-from-class="opacity-100"
                                leave-to-class="opacity-0"
                            >
                                <img
                                    v-if="currentImage && !currentImageBroken"
                                    :key="currentImage.id"
                                    :src="currentImage.large"
                                    :alt="currentImage.alt"
                                    width="1200"
                                    height="1500"
                                    class="h-full w-full cursor-zoom-in object-cover"
                                    @click="lightboxOpen = true"
                                    @error="imageErrorMap[currentImage.id] = true"
                                />
                                <div
                                    v-else
                                    :key="'fallback'"
                                    class="flex h-full w-full flex-col items-center justify-center gap-2 px-6 text-center text-stone-400"
                                >
                                    <ImageOff class="h-10 w-10 opacity-60" aria-hidden="true" />
                                    <span class="text-sm font-medium text-stone-500">
                                        Image unavailable
                                    </span>
                                </div>
                            </Transition>

                            <button
                                v-if="currentImage && !currentImageBroken"
                                type="button"
                                aria-label="Zoom image"
                                class="bg-paper/90 text-ink border-line absolute right-3 bottom-3 inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full border shadow-sm transition-transform active:scale-95"
                                @click="lightboxOpen = true"
                            >
                                <ZoomIn class="h-4 w-4" />
                            </button>

                            <template v-if="product.images.length > 1">
                                <button
                                    type="button"
                                    aria-label="Previous image"
                                    class="bg-paper/90 text-ink border-line absolute top-1/2 left-3 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border shadow-sm transition-transform active:scale-95"
                                    @click="prevImage"
                                >
                                    <ChevronLeft class="h-5 w-5" />
                                </button>
                                <button
                                    type="button"
                                    aria-label="Next image"
                                    class="bg-paper/90 text-ink border-line absolute top-1/2 right-3 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border shadow-sm transition-transform active:scale-95"
                                    @click="nextImage"
                                >
                                    <ChevronRight class="h-5 w-5" />
                                </button>
                            </template>
                        </div>

                        <div
                            v-if="product.images.length > 1"
                            class="no-scrollbar mt-3 flex gap-3 overflow-x-auto pb-1"
                        >
                            <button
                                v-for="(img, idx) in product.images"
                                :key="img.id"
                                type="button"
                                :aria-label="`View image ${idx + 1}`"
                                :aria-pressed="idx === activeImageIndex"
                                :class="[
                                    'h-20 w-16 shrink-0 cursor-pointer overflow-hidden rounded-lg border-2 transition-colors',
                                    idx === activeImageIndex
                                        ? 'border-brand-green'
                                        : 'border-line hover:border-brand-gold',
                                ]"
                                @click="activeImageIndex = idx"
                            >
                                <img
                                    :src="img.thumb"
                                    :alt="img.alt"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </button>
                        </div>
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

                    <div class="mt-5 flex flex-wrap items-baseline gap-3">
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
                        <UiBadge v-if="isUnavailableCombination" variant="neutral">
                            Option combination unavailable
                        </UiBadge>
                        <UiBadge v-else-if="!isInStock" variant="red">Out of stock</UiBadge>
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
                                    :aria-pressed="selectedAttrValues[attr.attribute_id] === val.id"
                                    :class="[
                                        'inline-flex min-h-[44px] cursor-pointer items-center gap-2 rounded-lg border px-4 text-sm font-medium transition-[background-color,border-color,color,transform] duration-150 active:scale-[0.97]',
                                        selectedAttrValues[attr.attribute_id] === val.id
                                            ? 'border-brand-green bg-brand-green text-white'
                                            : 'border-line bg-paper text-ink hover:bg-sand',
                                        !isValueAvailable(attr.attribute_id, val.id) &&
                                        selectedAttrValues[attr.attribute_id] !== val.id
                                            ? 'line-through opacity-55'
                                            : '',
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

                    <!-- Actions (mobile: stepper + wishlist row, full-width Add to basket below; sm+: single row) -->
                    <div ref="mainCtaRef" class="mt-7 flex flex-wrap items-center gap-3">
                        <div class="flex w-full items-center justify-between gap-3 sm:w-auto">
                            <UiQuantityStepper
                                v-model="quantity"
                                :max="Math.max(1, availableStock)"
                                :disabled="!isInStock"
                            />
                            <div class="sm:hidden">
                                <UiButton
                                    variant="secondary"
                                    size="lg"
                                    :aria-label="
                                        isWishlisted ? 'Remove from wishlist' : 'Add to wishlist'
                                    "
                                    @click="toggleWishlist"
                                >
                                    <Heart
                                        class="h-5 w-5"
                                        :class="isWishlisted ? 'fill-brand-red text-brand-red' : ''"
                                    />
                                    <span>{{ isWishlisted ? 'Saved' : 'Save' }}</span>
                                </UiButton>
                            </div>
                        </div>

                        <UiButton
                            size="lg"
                            class="w-full sm:w-auto sm:flex-1"
                            :disabled="!isInStock || isUnavailableCombination"
                            :loading="addingToBasket"
                            @click="handleAddToBasket"
                        >
                            {{
                                isUnavailableCombination
                                    ? 'Unavailable option'
                                    : isInStock
                                      ? 'Add to basket'
                                      : 'Out of stock'
                            }}
                        </UiButton>

                        <div class="hidden sm:block">
                            <UiButton
                                variant="secondary"
                                size="lg"
                                :aria-label="
                                    isWishlisted ? 'Remove from wishlist' : 'Add to wishlist'
                                "
                                @click="toggleWishlist"
                            >
                                <Heart
                                    class="h-5 w-5"
                                    :class="isWishlisted ? 'fill-brand-red text-brand-red' : ''"
                                />
                            </UiButton>
                        </div>
                    </div>

                    <!-- UK trust notes -->
                    <div
                        class="border-line bg-paper mt-8 grid grid-cols-1 gap-3 rounded-xl border p-4 sm:grid-cols-3"
                    >
                        <div class="flex items-center gap-2.5 text-xs">
                            <Truck class="text-brand-green h-4 w-4 shrink-0" />
                            <span>Free UK delivery over {{ freeShippingThreshold }}</span>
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

                    <!-- Details Tabs (scrollable single-line on mobile) -->
                    <div class="mt-8">
                        <div
                            role="tablist"
                            aria-label="Product details"
                            class="no-scrollbar border-line flex gap-4 overflow-x-auto border-b text-[13px] font-medium whitespace-nowrap sm:gap-6 sm:text-sm"
                        >
                            <button
                                id="tab-description"
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'description'"
                                :class="[
                                    'shrink-0 cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'description'
                                        ? 'border-brand-green text-brand-green'
                                        : 'hover:text-ink border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'description'"
                            >
                                Description
                            </button>
                            <button
                                v-if="product.specs.length > 0"
                                id="tab-specs"
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'specs'"
                                :class="[
                                    'shrink-0 cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'specs'
                                        ? 'border-brand-green text-brand-green'
                                        : 'hover:text-ink border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'specs'"
                            >
                                Specifications
                            </button>
                            <button
                                v-if="product.size_guide"
                                id="tab-size"
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'size'"
                                :class="[
                                    'shrink-0 cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'size'
                                        ? 'border-brand-green text-brand-green'
                                        : 'hover:text-ink border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'size'"
                            >
                                Size guide
                            </button>
                            <button
                                id="tab-delivery"
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === 'delivery'"
                                :class="[
                                    'shrink-0 cursor-pointer border-b-2 pb-3 transition-colors',
                                    activeTab === 'delivery'
                                        ? 'border-brand-green text-brand-green'
                                        : 'hover:text-ink border-transparent text-stone-600',
                                ]"
                                @click="activeTab = 'delivery'"
                            >
                                Delivery &amp; Returns
                            </button>
                        </div>

                        <div
                            role="tabpanel"
                            :aria-labelledby="`tab-${activeTab}`"
                            class="mt-4 text-sm leading-relaxed text-stone-600"
                        >
                            <!-- eslint-disable-next-line vue/no-v-html -->
                            <div
                                v-if="activeTab === 'description'"
                                v-html="product.description ?? ''"
                            />

                            <dl v-else-if="activeTab === 'specs'" class="divide-line divide-y">
                                <div
                                    v-for="spec in product.specs"
                                    :key="spec.name"
                                    class="flex justify-between gap-4 py-2.5"
                                >
                                    <dt class="text-ink font-medium">{{ spec.name }}</dt>
                                    <dd class="text-right">{{ spec.value }}</dd>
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
                                    Free standard UK delivery on orders over
                                    {{ freeShippingThreshold }}. Unused items may be returned within
                                    30 days under UK consumer regulations.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- UK Food & Allergen Information (shown only for food/grocery products) -->
            <section
                v-if="product.food_info"
                class="border-line bg-paper mt-12 rounded-2xl border p-6"
                aria-label="Food and allergen information"
            >
                <h2 class="text-ink font-serif text-xl font-semibold">
                    Ingredients, Allergens &amp; Origin
                </h2>
                <div class="mt-4 grid grid-cols-1 gap-5 text-sm md:grid-cols-2">
                    <div v-if="product.food_info.ingredients">
                        <p class="text-ink font-semibold">Ingredients</p>
                        <p class="mt-1 leading-relaxed text-stone-600">
                            {{ product.food_info.ingredients }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <p
                            v-if="product.food_info.allergens.contains.length > 0"
                            class="text-brand-red"
                        >
                            <strong class="font-semibold">Contains:</strong>
                            {{ product.food_info.allergens.contains.join(', ') }}
                        </p>
                        <p
                            v-if="product.food_info.allergens.may_contain.length > 0"
                            class="text-amber-800"
                        >
                            <strong class="font-semibold">May contain:</strong>
                            {{ product.food_info.allergens.may_contain.join(', ') }}
                        </p>
                        <p
                            v-if="product.food_info.allergens.free.length > 0"
                            class="text-brand-green"
                        >
                            <strong class="font-semibold">Verified free from:</strong>
                            {{ product.food_info.allergens.free.join(', ') }}
                        </p>
                        <p v-if="product.food_info.country_of_origin" class="text-stone-600">
                            <strong class="text-ink font-semibold">Origin:</strong>
                            {{ product.food_info.country_of_origin }}
                        </p>
                        <p v-if="product.food_info.net_weight" class="text-stone-600">
                            <strong class="text-ink font-semibold">Net weight:</strong>
                            {{ product.food_info.net_weight }}
                        </p>
                        <p v-if="product.food_info.storage_instructions" class="text-stone-600">
                            <strong class="text-ink font-semibold">Storage:</strong>
                            {{ product.food_info.storage_instructions }}
                        </p>
                    </div>
                </div>
            </section>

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
                                            :aria-label="`${star} stars`"
                                            :aria-pressed="reviewForm.rating === star"
                                            :class="[
                                                'h-11 w-11 cursor-pointer rounded-lg border text-sm font-semibold transition-colors active:scale-95',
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

        <!-- Sticky Mobile Add to Basket Bar -->
        <Transition
            enter-active-class="transition-transform duration-220 ease-[cubic-bezier(0.32,0.72,0,1)]"
            enter-from-class="translate-y-full"
            enter-to-class="translate-y-0"
            leave-active-class="transition-transform duration-160 ease-out"
            leave-from-class="translate-y-0"
            leave-to-class="translate-y-full"
        >
            <div
                v-if="showStickyBar"
                class="border-line bg-paper/98 fixed inset-x-0 bottom-0 z-30 border-t px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] shadow-[0_-6px_20px_rgba(28,25,23,0.08)] backdrop-blur-sm lg:hidden"
            >
                <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-ink truncate font-serif text-sm font-semibold">
                            {{ product.name }}
                        </p>
                        <p class="text-brand-green text-sm font-bold">
                            {{ formatPence(displayPricePence) }}
                        </p>
                    </div>
                    <UiButton
                        class="shrink-0"
                        :disabled="!isInStock || isUnavailableCombination"
                        :loading="addingToBasket"
                        @click="handleAddToBasket"
                    >
                        {{
                            isUnavailableCombination
                                ? 'Unavailable'
                                : isInStock
                                  ? 'Add to basket'
                                  : 'Out of stock'
                        }}
                    </UiButton>
                </div>
            </div>
        </Transition>

        <!-- Image Lightbox Modal -->
        <UiModal
            :open="lightboxOpen"
            :title="product.name"
            max-width="xl"
            @close="lightboxOpen = false"
        >
            <div class="bg-sand relative overflow-hidden rounded-xl">
                <img
                    v-if="currentImage && !currentImageBroken"
                    :src="currentImage.large"
                    :alt="currentImage.alt"
                    class="mx-auto max-h-[70vh] w-auto object-contain"
                />
                <template v-if="product.images.length > 1">
                    <button
                        type="button"
                        aria-label="Previous image"
                        class="bg-paper/90 text-ink border-line absolute top-1/2 left-3 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border shadow-sm"
                        @click="prevImage"
                    >
                        <ChevronLeft class="h-5 w-5" />
                    </button>
                    <button
                        type="button"
                        aria-label="Next image"
                        class="bg-paper/90 text-ink border-line absolute top-1/2 right-3 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border shadow-sm"
                        @click="nextImage"
                    >
                        <ChevronRight class="h-5 w-5" />
                    </button>
                </template>
            </div>
        </UiModal>
    </StorefrontLayout>
</template>
