<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { SlidersHorizontal, X } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiDrawer from '@/Components/ui/UiDrawer.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';
import UiPagination, { type PaginationLink } from '@/Components/ui/UiPagination.vue';
import UiSelect from '@/Components/ui/UiSelect.vue';
import AlponaDivider from '@/Components/ui/AlponaDivider.vue';
import ProductCard from '@/Components/product/ProductCard.vue';
import FilterSidebar from '@/Components/product/FilterSidebar.vue';
import type { CategorySummary, FilterableAttribute, ProductCardItem } from '@/types/catalogue';

const props = defineProps<{
    title: string;
    category: CategorySummary | null;
    products: {
        data: ProductCardItem[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
    };
    categories: CategorySummary[];
    filterableAttributes: FilterableAttribute[];
    filters: Record<string, unknown>;
}>();

function parseAttrFilters(rawFilters: Record<string, unknown>): Record<string, string[]> {
    const raw = rawFilters.attr as Record<string, string | string[]> | undefined;
    if (!raw) return {};
    const parsed: Record<string, string[]> = {};
    for (const [k, v] of Object.entries(raw)) {
        parsed[k] = Array.isArray(v) ? v : v.split(',').filter(Boolean);
    }
    return parsed;
}

const mobileFiltersOpen = ref(false);
const isFiltering = ref(false);
const inStock = ref(Boolean(props.filters.in_stock));
const onSale = ref(Boolean(props.filters.on_sale));
const minPrice = ref(typeof props.filters.min_price === 'string' ? props.filters.min_price : '');
const maxPrice = ref(typeof props.filters.max_price === 'string' ? props.filters.max_price : '');
const sort = ref(typeof props.filters.sort === 'string' ? props.filters.sort : 'featured');
const selectedAttrs = ref<Record<string, string[]>>(parseAttrFilters(props.filters));

// Keep filter controls synchronized on Inertia navigation, back/forward, and category switches
watch(
    () => [props.filters, props.category?.slug] as const,
    ([nextFilters]) => {
        inStock.value = Boolean(nextFilters.in_stock);
        onSale.value = Boolean(nextFilters.on_sale);
        minPrice.value = typeof nextFilters.min_price === 'string' ? nextFilters.min_price : '';
        maxPrice.value = typeof nextFilters.max_price === 'string' ? nextFilters.max_price : '';
        sort.value = typeof nextFilters.sort === 'string' ? nextFilters.sort : 'featured';
        selectedAttrs.value = parseAttrFilters(nextFilters);
    },
    { deep: true },
);

const sortOptions = [
    { value: 'featured', label: 'Featured' },
    { value: 'newest', label: 'Newest arrivals' },
    { value: 'price_asc', label: 'Price: Low to high' },
    { value: 'price_desc', label: 'Price: High to low' },
    { value: 'rating', label: 'Best rated' },
];

interface ActiveChip {
    key: string;
    label: string;
    remove: () => void;
}

const activeChips = computed<ActiveChip[]>(() => {
    const chips: ActiveChip[] = [];

    if (inStock.value) {
        chips.push({
            key: 'in_stock',
            label: 'In stock only',
            remove: () => {
                inStock.value = false;
                applyFilters();
            },
        });
    }

    if (onSale.value) {
        chips.push({
            key: 'on_sale',
            label: 'On sale',
            remove: () => {
                onSale.value = false;
                applyFilters();
            },
        });
    }

    if (minPrice.value || maxPrice.value) {
        chips.push({
            key: 'price',
            label: `£${minPrice.value || '0'} – £${maxPrice.value || 'Any'}`,
            remove: () => {
                minPrice.value = '';
                maxPrice.value = '';
                applyFilters();
            },
        });
    }

    for (const [attrSlug, values] of Object.entries(selectedAttrs.value)) {
        const attrMeta = props.filterableAttributes.find((a) => a.slug === attrSlug);
        for (const valSlug of values) {
            const valMeta = attrMeta?.values.find((v) => v.slug === valSlug);
            chips.push({
                key: `${attrSlug}:${valSlug}`,
                label: `${attrMeta?.name ?? attrSlug}: ${valMeta?.value ?? valSlug}`,
                remove: () => {
                    toggleAttr(attrSlug, valSlug);
                    applyFilters();
                },
            });
        }
    }

    return chips;
});

function toggleAttr(attrSlug: string, valueSlug: string): void {
    const current = selectedAttrs.value[attrSlug] ?? [];
    if (current.includes(valueSlug)) {
        selectedAttrs.value[attrSlug] = current.filter((s) => s !== valueSlug);
    } else {
        selectedAttrs.value[attrSlug] = [...current, valueSlug];
    }
}

function applyFilters(): void {
    const query: Record<string, unknown> = {};
    if (props.filters.q) query.q = props.filters.q;
    if (inStock.value) query.in_stock = 1;
    if (onSale.value) query.on_sale = 1;
    if (minPrice.value) query.min_price = minPrice.value;
    if (maxPrice.value) query.max_price = maxPrice.value;
    if (sort.value && sort.value !== 'featured') query.sort = sort.value;

    const attrParams: Record<string, string> = {};
    for (const [slug, values] of Object.entries(selectedAttrs.value)) {
        if (values.length > 0) {
            attrParams[slug] = values.join(',');
        }
    }
    if (Object.keys(attrParams).length > 0) {
        query.attr = attrParams;
    }

    const basePath = props.category
        ? `/category/${props.category.slug}`
        : props.filters.q
          ? '/search'
          : '/shop';

    router.get(basePath, query as Record<string, string>, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
            isFiltering.value = true;
        },
        onFinish: () => {
            isFiltering.value = false;
        },
    });
}

function clearFilters(): void {
    inStock.value = false;
    onSale.value = false;
    minPrice.value = '';
    maxPrice.value = '';
    sort.value = 'featured';
    selectedAttrs.value = {};
    const basePath = props.category ? `/category/${props.category.slug}` : '/shop';
    router.get(basePath);
}
</script>

<template>
    <StorefrontLayout>
        <Head :title="title" />

        <!-- Bespoke Nakshi Kantha Shop Header Banner -->
        <section class="bg-alpona-hero border-brand-gold/50 border-b-2">
            <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10">
                <div
                    class="flex flex-col justify-between gap-4 rounded-2xl border border-[#E8C56E]/45 bg-[#1E104A]/85 p-6 shadow-xl backdrop-blur-[2px] sm:flex-row sm:items-end sm:p-8"
                >
                    <div>
                        <nav aria-label="Breadcrumb" class="text-xs text-[#F3E7D3]/85">
                            <ol class="flex flex-wrap items-center gap-1.5">
                                <li>
                                    <Link href="/" class="hover:text-[#F2B705]">Home</Link>
                                </li>
                                <li aria-hidden="true">/</li>
                                <li>
                                    <Link href="/shop" class="hover:text-[#F2B705]">Shop</Link>
                                </li>
                                <template v-if="category?.parent">
                                    <li aria-hidden="true">/</li>
                                    <li>
                                        <Link
                                            :href="`/category/${category.parent.slug}`"
                                            class="hover:text-[#F2B705]"
                                        >
                                            {{ category.parent.name }}
                                        </Link>
                                    </li>
                                </template>
                                <template v-if="category">
                                    <li aria-hidden="true">/</li>
                                    <li class="font-medium text-[#F2B705]">{{ category.name }}</li>
                                </template>
                            </ol>
                        </nav>

                        <p class="mt-3 text-xs font-semibold tracking-wide text-[#F2B705]">
                            সংগ্রহ ও পণ্যসম্ভার
                        </p>
                        <h1
                            class="mt-1 font-serif text-3xl font-semibold text-[#FFFDF8] sm:text-4xl"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="category?.description"
                            class="mt-2 max-w-2xl text-sm text-[#F3E7D3]"
                        >
                            {{ category.description }}
                        </p>
                        <p v-else class="mt-2 max-w-2xl text-sm text-[#F3E7D3]">
                            Curated Bangladeshi sarees, Panjabis, literature, handicrafts, and teas
                            — stocked in the UK.
                        </p>
                    </div>

                    <div
                        class="shrink-0 rounded-xl border border-[#E8C56E]/40 bg-[#FFFDF8]/10 px-4 py-2.5 text-center"
                    >
                        <p class="font-serif text-2xl font-semibold text-[#F2B705]">
                            {{ products.total }}
                        </p>
                        <p class="text-xs text-[#F3E7D3]">
                            {{ products.total === 1 ? 'Piece' : 'Pieces' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
            <!-- Mobile & Tablet Quick Category Pills (hidden on desktop where sidebar shows categories) -->
            <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-1 lg:hidden">
                <Link
                    href="/shop"
                    :class="[
                        'inline-flex min-h-[44px] shrink-0 items-center rounded-full border px-4 text-sm font-medium transition-colors',
                        !category
                            ? 'border-[#1E104A] bg-[#1E104A] text-[#FFFDF8]'
                            : 'border-line bg-paper text-ink hover:border-brand-gold',
                    ]"
                >
                    All products
                </Link>
                <Link
                    v-for="cat in categories"
                    :key="cat.slug"
                    :href="`/category/${cat.slug}`"
                    :class="[
                        'inline-flex min-h-[44px] shrink-0 items-center rounded-full border px-4 text-sm font-medium transition-colors',
                        category?.slug === cat.slug || category?.parent?.slug === cat.slug
                            ? 'border-brand-green bg-brand-green text-white'
                            : 'border-line bg-paper text-ink hover:border-brand-gold',
                    ]"
                >
                    {{ cat.name }}
                </Link>
            </div>

            <!-- Subcategory chips -->
            <div
                v-if="category?.children && category.children.length > 0"
                class="mt-3 flex flex-wrap gap-2"
            >
                <Link
                    v-for="child in category.children"
                    :key="child.slug"
                    :href="`/category/${child.slug}`"
                    class="border-brand-gold/40 bg-brand-gold-soft text-ink hover:border-brand-terracotta rounded-full border px-3.5 py-1 text-xs font-semibold transition-colors"
                >
                    {{ child.name }}
                </Link>
            </div>

            <!-- Main grid -->
            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Desktop Sticky Sidebar -->
                <div class="hidden lg:col-span-3 lg:block">
                    <div
                        class="border-line bg-paper/95 sticky top-24 rounded-2xl border p-5 shadow-xs"
                    >
                        <FilterSidebar
                            v-model:in-stock="inStock"
                            v-model:on-sale="onSale"
                            v-model:min-price="minPrice"
                            v-model:max-price="maxPrice"
                            :categories="categories"
                            :filterable-attributes="filterableAttributes"
                            :active-category-slug="category?.slug"
                            :selected-attrs="selectedAttrs"
                            @toggle-attr="toggleAttr"
                            @apply="applyFilters"
                            @clear="clearFilters"
                        />
                    </div>
                </div>

                <!-- Product Grid Column -->
                <div class="lg:col-span-9">
                    <!-- Toolbar -->
                    <div
                        class="border-line bg-paper flex flex-wrap items-center justify-between gap-3 rounded-2xl border px-4 py-3 shadow-2xs"
                    >
                        <div class="flex items-center gap-3">
                            <UiButton
                                variant="secondary"
                                size="md"
                                class="lg:hidden"
                                @click="mobileFiltersOpen = true"
                            >
                                <SlidersHorizontal class="h-4 w-4" />
                                Filters
                                <span
                                    v-if="activeChips.length > 0"
                                    class="bg-brand-green rounded-full px-1.5 py-0.5 text-[10px] font-semibold text-white"
                                >
                                    {{ activeChips.length }}
                                </span>
                            </UiButton>

                            <p class="text-sm text-stone-600">
                                Showing
                                <span class="text-ink font-semibold">
                                    {{ products.from ?? 0 }}–{{ products.to ?? 0 }}
                                </span>
                                of
                                <span class="text-ink font-semibold">{{ products.total }}</span>
                                products
                            </p>
                        </div>

                        <div class="w-48">
                            <UiSelect
                                v-model="sort"
                                :options="sortOptions"
                                aria-label="Sort products"
                                @update:model-value="applyFilters"
                            />
                        </div>
                    </div>

                    <!-- Active Filter Chips -->
                    <div
                        v-if="activeChips.length > 0"
                        class="mt-4 flex flex-wrap items-center gap-2"
                    >
                        <button
                            v-for="chip in activeChips"
                            :key="chip.key"
                            type="button"
                            class="border-brand-gold/50 bg-paper text-ink hover:border-brand-red hover:text-brand-red inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-colors"
                            @click="chip.remove"
                        >
                            <span>{{ chip.label }}</span>
                            <X class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            class="text-brand-terracotta cursor-pointer px-2 text-xs font-semibold underline"
                            @click="clearFilters"
                        >
                            Clear all
                        </button>
                    </div>

                    <!-- Products Grid -->
                    <div
                        v-if="products.data.length > 0"
                        :class="[
                            'mt-6 grid grid-cols-2 gap-4 transition-opacity duration-150 sm:gap-5 md:grid-cols-3',
                            isFiltering ? 'pointer-events-none opacity-60' : 'opacity-100',
                        ]"
                    >
                        <ProductCard
                            v-for="product in products.data"
                            :key="product.id"
                            :product="product"
                        />
                    </div>

                    <UiEmptyState
                        v-else
                        class="mt-6"
                        title="No matching products found"
                        description="Try adjusting your filters or clearing your search query to browse the full Mamabari collection."
                    >
                        <template #action>
                            <UiButton @click="clearFilters">Clear filters</UiButton>
                        </template>
                    </UiEmptyState>

                    <div class="mt-10 space-y-6">
                        <AlponaDivider />
                        <UiPagination :links="products.links" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile Filters Drawer -->
        <UiDrawer
            :open="mobileFiltersOpen"
            title="Filters"
            side="left"
            @close="mobileFiltersOpen = false"
        >
            <FilterSidebar
                v-model:in-stock="inStock"
                v-model:on-sale="onSale"
                v-model:min-price="minPrice"
                v-model:max-price="maxPrice"
                :categories="categories"
                :filterable-attributes="filterableAttributes"
                :active-category-slug="category?.slug"
                :selected-attrs="selectedAttrs"
                @toggle-attr="toggleAttr"
                @apply="
                    applyFilters();
                    mobileFiltersOpen = false;
                "
                @clear="
                    clearFilters();
                    mobileFiltersOpen = false;
                "
            />
        </UiDrawer>
    </StorefrontLayout>
</template>
