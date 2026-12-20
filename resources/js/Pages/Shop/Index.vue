<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { SlidersHorizontal } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiBreadcrumbs, { type BreadcrumbItem } from '@/Components/ui/UiBreadcrumbs.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiDrawer from '@/Components/ui/UiDrawer.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';
import UiPagination, { type PaginationLink } from '@/Components/ui/UiPagination.vue';
import UiSelect from '@/Components/ui/UiSelect.vue';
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

const mobileFiltersOpen = ref(false);
const inStock = ref(Boolean(props.filters.in_stock));
const onSale = ref(Boolean(props.filters.on_sale));
const minPrice = ref(typeof props.filters.min_price === 'string' ? props.filters.min_price : '');
const maxPrice = ref(typeof props.filters.max_price === 'string' ? props.filters.max_price : '');
const sort = ref(typeof props.filters.sort === 'string' ? props.filters.sort : 'featured');
const selectedAttrs = ref<Record<string, string[]>>(
    (() => {
        const raw = props.filters.attr as Record<string, string | string[]> | undefined;
        if (!raw) return {};
        const parsed: Record<string, string[]> = {};
        for (const [k, v] of Object.entries(raw)) {
            parsed[k] = Array.isArray(v) ? v : v.split(',').filter(Boolean);
        }
        return parsed;
    })(),
);

const breadcrumbs = computed<BreadcrumbItem[]>(() => {
    const items: BreadcrumbItem[] = [
        { label: 'Home', href: '/' },
        { label: 'Shop', href: '/shop' },
    ];
    if (props.category?.parent) {
        items.push({
            label: props.category.parent.name,
            href: `/category/${props.category.parent.slug}`,
        });
    }
    if (props.category) {
        items.push({ label: props.category.name });
    } else if (props.filters.q) {
        items.push({ label: `Search: ${String(props.filters.q)}` });
    }
    return items;
});

const sortOptions = [
    { value: 'featured', label: 'Featured' },
    { value: 'newest', label: 'Newest arrivals' },
    { value: 'price_asc', label: 'Price: Low to high' },
    { value: 'price_desc', label: 'Price: High to low' },
    { value: 'rating', label: 'Best rated' },
];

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

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:py-10">
            <UiBreadcrumbs :items="breadcrumbs" />

            <!-- Header -->
            <div class="mt-4 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <h1 class="text-ink font-serif text-3xl font-semibold sm:text-4xl">
                        {{ title }}
                    </h1>
                    <p v-if="category?.description" class="mt-2 max-w-2xl text-sm text-stone-600">
                        {{ category.description }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <UiButton
                        variant="secondary"
                        size="sm"
                        class="lg:hidden"
                        @click="mobileFiltersOpen = true"
                    >
                        <SlidersHorizontal class="h-4 w-4" />
                        Filters
                    </UiButton>

                    <div class="w-48">
                        <UiSelect
                            v-model="sort"
                            :options="sortOptions"
                            aria-label="Sort products"
                            @update:model-value="applyFilters"
                        />
                    </div>
                </div>
            </div>

            <!-- Subcategory chips -->
            <div
                v-if="category?.children && category.children.length > 0"
                class="mt-5 flex flex-wrap gap-2"
            >
                <Link
                    v-for="child in category.children"
                    :key="child.slug"
                    :href="`/category/${child.slug}`"
                    class="border-line bg-paper text-ink hover:border-brand-green rounded-full border px-4 py-1.5 text-sm font-medium transition-colors"
                >
                    {{ child.name }}
                </Link>
            </div>

            <!-- Main grid -->
            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <div class="hidden lg:col-span-3 lg:block">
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

                <div class="lg:col-span-9">
                    <p class="mb-4 text-sm text-stone-600">
                        Showing {{ products.from ?? 0 }}–{{ products.to ?? 0 }} of
                        {{ products.total }} products
                    </p>

                    <div
                        v-if="products.data.length > 0"
                        class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3"
                    >
                        <ProductCard
                            v-for="product in products.data"
                            :key="product.id"
                            :product="product"
                        />
                    </div>

                    <UiEmptyState
                        v-else
                        title="No matching products found"
                        description="Try adjusting your filters or clearing your search query."
                    >
                        <template #action>
                            <UiButton @click="clearFilters">Clear filters</UiButton>
                        </template>
                    </UiEmptyState>

                    <div class="mt-10">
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
