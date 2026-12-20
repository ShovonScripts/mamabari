<script setup lang="ts">
import { ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Menu, Search, ShoppingBag, Heart, User } from 'lucide-vue-next';
import UiDrawer from '@/Components/ui/UiDrawer.vue';
import UiModal from '@/Components/ui/UiModal.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import { formatPence } from '@/Composables/useFormatPrice';

const page = usePage<{
    auth: { user: { id: number; name: string; email: string } | null };
}>();

const mobileMenuOpen = ref(false);
const searchModalOpen = ref(false);
const basketDrawerOpen = ref(false);
const searchQuery = ref('');
const suggestions = ref<{
    products: {
        id: number;
        name: string;
        slug: string;
        price_pence: number;
        image_url: string | null;
    }[];
    categories: { id: number; name: string; slug: string }[];
}>({ products: [], categories: [] });
const isSearching = ref(false);

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

watch(searchQuery, (term) => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    const clean = term.trim();
    if (clean.length < 2) {
        suggestions.value = { products: [], categories: [] };
        return;
    }

    debounceTimer = setTimeout(async () => {
        isSearching.value = true;
        try {
            const response = await fetch(
                `/api/v1/search/suggestions?q=${encodeURIComponent(clean)}`,
                { headers: { Accept: 'application/json' } },
            );
            if (response.ok) {
                const payload = (await response.json()) as { data: typeof suggestions.value };
                suggestions.value = payload.data;
            }
        } finally {
            isSearching.value = false;
        }
    }, 220);
});

function submitSearch(): void {
    const clean = searchQuery.value.trim();
    searchModalOpen.value = false;
    router.get('/search', clean ? { q: clean } : {});
}

const navLinks = [
    { label: 'Shop All', href: '/shop' },
    { label: 'Clothing', href: '/category/clothing' },
    { label: 'Books', href: '/category/books' },
    { label: 'Handicrafts', href: '/category/handicrafts' },
    { label: 'Pantry & Tea', href: '/category/pantry' },
];
</script>

<template>
    <div class="bg-brand-green text-white">
        <div
            class="mx-auto max-w-7xl px-4 py-2 text-center text-xs font-medium tracking-wide sm:text-sm"
        >
            Free UK delivery on orders over £60 · Dispatched from London
        </div>
    </div>

    <header class="border-line bg-paper/95 sticky top-0 z-40 border-b backdrop-blur-sm">
        <div
            class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:h-20 sm:px-6"
        >
            <button
                type="button"
                class="text-ink hover:bg-sand inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg lg:hidden"
                aria-label="Open navigation menu"
                @click="mobileMenuOpen = true"
            >
                <Menu class="h-6 w-6" />
            </button>

            <Link href="/" class="flex items-center gap-2.5">
                <span class="text-ink font-serif text-2xl font-semibold tracking-tight sm:text-3xl">
                    Mamabari
                </span>
            </Link>

            <nav aria-label="Primary" class="hidden items-center gap-7 lg:flex">
                <Link
                    v-for="item in navLinks"
                    :key="item.label"
                    :href="item.href"
                    class="text-ink hover:text-brand-green text-sm font-medium transition-colors"
                >
                    {{ item.label }}
                </Link>
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                <button
                    type="button"
                    class="text-ink hover:bg-sand inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg"
                    aria-label="Search products"
                    @click="searchModalOpen = true"
                >
                    <Search class="h-5 w-5" />
                </button>

                <Link
                    href="/wishlist"
                    class="text-ink hover:bg-sand hidden h-11 w-11 items-center justify-center rounded-lg sm:inline-flex"
                    aria-label="Wishlist"
                >
                    <Heart class="h-5 w-5" />
                </Link>

                <Link
                    :href="page.props.auth.user ? '/account' : '/login'"
                    class="text-ink hover:bg-sand inline-flex h-11 w-11 items-center justify-center rounded-lg"
                    :aria-label="page.props.auth.user ? 'Your account' : 'Sign in'"
                >
                    <User class="h-5 w-5" />
                </Link>

                <button
                    type="button"
                    class="text-ink hover:bg-sand relative inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg"
                    aria-label="Open basket"
                    @click="basketDrawerOpen = true"
                >
                    <ShoppingBag class="h-5 w-5" />
                    <span
                        class="bg-brand-green absolute top-1.5 right-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full px-1 text-[10px] font-semibold text-white"
                    >
                        0
                    </span>
                </button>
            </div>
        </div>
    </header>

    <UiDrawer :open="mobileMenuOpen" title="Menu" side="left" @close="mobileMenuOpen = false">
        <nav aria-label="Mobile navigation" class="flex flex-col gap-1">
            <Link
                v-for="item in navLinks"
                :key="item.label"
                :href="item.href"
                class="text-ink hover:bg-sand flex min-h-[44px] items-center rounded-lg px-3 text-base font-medium"
                @click="mobileMenuOpen = false"
            >
                {{ item.label }}
            </Link>
            <hr class="border-line my-3" />
            <Link
                href="/wishlist"
                class="text-ink hover:bg-sand flex min-h-[44px] items-center rounded-lg px-3 text-sm font-medium"
                @click="mobileMenuOpen = false"
            >
                Wishlist
            </Link>
            <Link
                :href="page.props.auth.user ? '/account' : '/login'"
                class="text-ink hover:bg-sand flex min-h-[44px] items-center rounded-lg px-3 text-sm font-medium"
                @click="mobileMenuOpen = false"
            >
                {{ page.props.auth.user ? 'My Account' : 'Sign in / Register' }}
            </Link>
        </nav>
    </UiDrawer>

    <UiModal
        :open="searchModalOpen"
        title="Search Mamabari"
        max-width="lg"
        @close="searchModalOpen = false"
    >
        <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="submitSearch">
            <UiInput
                v-model="searchQuery"
                placeholder="Search Jamdani, Panjabi, Bengali books, tea..."
                aria-label="Search query"
            />
            <UiButton type="submit">Search</UiButton>
        </form>

        <div
            v-if="suggestions.categories.length > 0 || suggestions.products.length > 0"
            class="mt-4 space-y-4"
        >
            <div v-if="suggestions.categories.length > 0">
                <p class="text-xs font-semibold tracking-wider text-stone-600 uppercase">
                    Categories
                </p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <Link
                        v-for="cat in suggestions.categories"
                        :key="cat.id"
                        :href="`/category/${cat.slug}`"
                        class="border-line bg-sand text-ink hover:border-brand-green rounded-full border px-3 py-1 text-xs font-medium"
                        @click="searchModalOpen = false"
                    >
                        {{ cat.name }}
                    </Link>
                </div>
            </div>

            <div v-if="suggestions.products.length > 0">
                <p class="text-xs font-semibold tracking-wider text-stone-600 uppercase">
                    Products
                </p>
                <ul class="divide-line mt-2 divide-y">
                    <li v-for="item in suggestions.products" :key="item.id">
                        <Link
                            :href="`/product/${item.slug}`"
                            class="hover:bg-sand flex items-center justify-between gap-3 rounded-lg p-2 transition-colors"
                            @click="searchModalOpen = false"
                        >
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="item.image_url"
                                    :src="item.image_url"
                                    :alt="item.name"
                                    class="h-12 w-10 rounded object-cover"
                                />
                                <span class="text-ink text-sm font-medium">{{ item.name }}</span>
                            </div>
                            <span class="text-ink text-sm font-semibold">
                                {{ formatPence(item.price_pence) }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
        </div>

        <p v-else class="mt-3 text-xs text-stone-600">
            {{
                isSearching
                    ? 'Searching...'
                    : 'Search across our UK catalogue of clothing, books, handicrafts, and pantry staples.'
            }}
        </p>
    </UiModal>

    <UiDrawer :open="basketDrawerOpen" title="Your Basket" @close="basketDrawerOpen = false">
        <div class="flex h-full flex-col items-center justify-center py-12 text-center">
            <ShoppingBag class="mb-3 h-10 w-10 text-stone-400" />
            <p class="text-ink font-serif text-lg font-semibold">Your basket is empty</p>
            <p class="mt-1 max-w-xs text-sm text-stone-600">
                Explore our curated Bangladeshi clothing, books, and crafts.
            </p>
            <Link href="/shop" class="mt-5" @click="basketDrawerOpen = false">
                <UiButton>Explore catalogue</UiButton>
            </Link>
        </div>
    </UiDrawer>
</template>
