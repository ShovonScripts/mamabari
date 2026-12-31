<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Menu, Minus, Plus, Search, ShoppingBag, Heart, User, Trash2 } from 'lucide-vue-next';
import UiDrawer from '@/Components/ui/UiDrawer.vue';
import UiModal from '@/Components/ui/UiModal.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import { formatPence } from '@/Composables/useFormatPrice';
import type { BasketSummary } from '@/types/basket';

const page = usePage<{
    announcementBar?: string | null;
    auth: { user: { id: number; name: string; email: string } | null };
    basket: BasketSummary;
    wishlistIds: number[];
}>();

const basket = computed(() => page.props.basket);
const wishlistCount = computed(() => page.props.wishlistIds?.length ?? 0);

const freeDeliveryProgress = computed(() => {
    const threshold = basket.value?.free_shipping_threshold_pence ?? 0;
    if (threshold <= 0) return 100;
    return Math.min(
        100,
        Math.round(((basket.value?.total_before_shipping_pence ?? 0) / threshold) * 100),
    );
});

const mobileMenuOpen = ref(false);
const searchModalOpen = ref(false);
const basketDrawerOpen = ref(false);
const busyItemId = ref<number | null>(null);
const searchQuery = ref('');
const hasSearched = ref(false);
const searchInputRef = ref<{ focus: () => void } | null>(null);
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
let searchAbortController: AbortController | null = null;

watch(searchModalOpen, async (isOpen) => {
    if (isOpen) {
        await nextTick();
        searchInputRef.value?.focus();
    } else if (searchAbortController) {
        searchAbortController.abort();
        searchAbortController = null;
    }
});

watch(searchQuery, (term) => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    if (searchAbortController) {
        searchAbortController.abort();
        searchAbortController = null;
    }

    const clean = term.trim();
    if (clean.length < 2) {
        suggestions.value = { products: [], categories: [] };
        hasSearched.value = false;
        isSearching.value = false;
        return;
    }

    isSearching.value = true;
    debounceTimer = setTimeout(async () => {
        const controller = new AbortController();
        searchAbortController = controller;
        try {
            const response = await fetch(
                `/api/v1/search/suggestions?q=${encodeURIComponent(clean)}`,
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            );
            if (response.ok) {
                const payload = (await response.json()) as { data: typeof suggestions.value };
                suggestions.value = payload.data;
                hasSearched.value = true;
            }
        } catch (err) {
            if (!(err instanceof DOMException && err.name === 'AbortError')) {
                suggestions.value = { products: [], categories: [] };
                hasSearched.value = true;
            }
        } finally {
            if (searchAbortController === controller) {
                isSearching.value = false;
                searchAbortController = null;
            }
        }
    }, 220);
});

function handleGlobalShortcut(event: KeyboardEvent): void {
    const target = event.target as HTMLElement | null;
    const isTyping =
        target &&
        (target.tagName === 'INPUT' ||
            target.tagName === 'TEXTAREA' ||
            target.tagName === 'SELECT' ||
            target.isContentEditable);

    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k' && !isTyping) {
        event.preventDefault();
        searchModalOpen.value = true;
    }
}

onMounted(() => window.addEventListener('keydown', handleGlobalShortcut));
onUnmounted(() => {
    window.removeEventListener('keydown', handleGlobalShortcut);
    if (debounceTimer) clearTimeout(debounceTimer);
    if (searchAbortController) searchAbortController.abort();
});

function submitSearch(): void {
    const clean = searchQuery.value.trim();
    searchModalOpen.value = false;
    router.get('/search', clean ? { q: clean } : {});
}

function updateDrawerQty(itemId: number, newQty: number): void {
    if (busyItemId.value !== null) return;
    busyItemId.value = itemId;
    router.patch(
        `/basket/items/${itemId}`,
        { quantity: newQty },
        {
            preserveScroll: true,
            onFinish: () => {
                busyItemId.value = null;
            },
        },
    );
}

function removeDrawerItem(itemId: number): void {
    if (busyItemId.value !== null) return;
    busyItemId.value = itemId;
    router.delete(`/basket/items/${itemId}`, {
        preserveScroll: true,
        onFinish: () => {
            busyItemId.value = null;
        },
    });
}

function isNavActive(href: string): boolean {
    const path = page.url.split('?')[0];
    if (href === '/shop') {
        return path === '/shop' || path === '/search';
    }
    return path === href || path.startsWith(`${href}/`);
}

const navLinks = [
    { label: 'Shop All', href: '/shop' },
    { label: 'Clothing', href: '/category/clothing' },
    { label: 'Books', href: '/category/books' },
    { label: 'Handicrafts', href: '/category/handicrafts' },
    { label: 'Pantry & Tea', href: '/category/pantry' },
    { label: 'Combos', href: '/combos' },
];
</script>

<template>
    <div
        v-if="page.props.announcementBar"
        class="bg-announcement-bar border-brand-gold/45 border-b text-[#FFFDF8]"
    >
        <div
            class="mx-auto max-w-7xl px-4 py-2 text-center text-xs leading-snug font-medium tracking-wide text-balance sm:text-sm"
        >
            {{ page.props.announcementBar }}
        </div>
    </div>

    <header class="border-line bg-paper/95 sticky top-0 z-40 border-b backdrop-blur-sm">
        <div
            class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 px-3 sm:h-20 sm:gap-4 sm:px-6"
        >
            <button
                type="button"
                class="text-ink hover:bg-sand inline-flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-lg transition-colors active:scale-95 lg:hidden"
                aria-label="Open navigation menu"
                @click="mobileMenuOpen = true"
            >
                <Menu class="h-6 w-6" />
            </button>

            <Link href="/" class="flex min-w-0 shrink flex-col leading-none">
                <span
                    class="text-brand-green font-serif text-xl font-semibold tracking-tight whitespace-nowrap sm:text-3xl"
                >
                    Mamabari
                </span>
                <span
                    class="text-brand-terracotta mt-0.5 truncate text-[10px] font-medium tracking-wide sm:text-[11px]"
                >
                    মামাবাড়ি · Bengal Heritage UK
                </span>
            </Link>

            <nav aria-label="Primary" class="hidden items-center gap-6 lg:flex">
                <Link
                    v-for="item in navLinks"
                    :key="item.label"
                    :href="item.href"
                    :aria-current="isNavActive(item.href) ? 'page' : undefined"
                    :class="[
                        'relative py-1 text-sm font-medium transition-colors',
                        isNavActive(item.href)
                            ? 'text-brand-green font-semibold'
                            : 'text-ink hover:text-brand-green',
                    ]"
                >
                    {{ item.label }}
                    <span
                        v-if="isNavActive(item.href)"
                        class="bg-brand-green absolute inset-x-0 -bottom-0.5 h-0.5 rounded-full"
                        aria-hidden="true"
                    />
                </Link>
            </nav>

            <div class="flex shrink-0 items-center gap-0.5 sm:gap-2">
                <button
                    type="button"
                    class="text-ink hover:bg-sand inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg transition-colors active:scale-95"
                    aria-label="Search products"
                    @click="searchModalOpen = true"
                >
                    <Search class="h-5 w-5" />
                </button>

                <Link
                    href="/wishlist"
                    class="text-ink hover:bg-sand relative hidden h-11 w-11 items-center justify-center rounded-lg transition-colors active:scale-95 sm:inline-flex"
                    aria-label="Wishlist"
                >
                    <Heart class="h-5 w-5" />
                    <span
                        v-if="wishlistCount > 0"
                        class="bg-brand-red absolute top-1.5 right-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full px-1 text-[10px] font-semibold text-white"
                    >
                        {{ wishlistCount }}
                    </span>
                </Link>

                <Link
                    :href="page.props.auth.user ? '/account' : '/login'"
                    class="text-ink hover:bg-sand inline-flex h-11 w-11 items-center justify-center rounded-lg transition-colors active:scale-95"
                    :aria-label="page.props.auth.user ? 'Your account' : 'Sign in'"
                >
                    <User class="h-5 w-5" />
                </Link>

                <button
                    type="button"
                    class="text-ink hover:bg-sand relative inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg transition-colors active:scale-95"
                    aria-label="Open basket"
                    @click="basketDrawerOpen = true"
                >
                    <ShoppingBag class="h-5 w-5" />
                    <span
                        class="bg-brand-green absolute top-1.5 right-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full px-1 text-[10px] font-semibold text-white"
                    >
                        {{ basket?.item_count ?? 0 }}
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
                :class="[
                    'flex min-h-[44px] items-center rounded-lg px-3 text-base font-medium transition-colors',
                    isNavActive(item.href)
                        ? 'bg-brand-green-soft text-brand-green font-semibold'
                        : 'text-ink hover:bg-sand',
                ]"
                @click="mobileMenuOpen = false"
            >
                {{ item.label }}
            </Link>
            <hr class="border-line my-3" />
            <Link
                href="/wishlist"
                class="text-ink hover:bg-sand flex min-h-[44px] items-center justify-between rounded-lg px-3 text-sm font-medium"
                @click="mobileMenuOpen = false"
            >
                <span>Wishlist</span>
                <span
                    v-if="wishlistCount > 0"
                    class="bg-brand-red rounded-full px-2 py-0.5 text-xs font-semibold text-white"
                >
                    {{ wishlistCount }}
                </span>
            </Link>
            <Link
                href="/track-order"
                class="text-ink hover:bg-sand flex min-h-[44px] items-center rounded-lg px-3 text-sm font-medium"
                @click="mobileMenuOpen = false"
            >
                Track Your Order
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
                ref="searchInputRef"
                v-model="searchQuery"
                placeholder="Search Jamdani, Panjabi, Bengali books, tea..."
                aria-label="Search query"
            />
            <UiButton type="submit">Search</UiButton>
        </form>

        <div v-if="isSearching" class="mt-4 space-y-2.5" aria-live="polite">
            <div v-for="n in 3" :key="n" class="flex animate-pulse items-center gap-3 p-1">
                <div class="bg-sand h-12 w-10 rounded" />
                <div class="flex-1 space-y-2">
                    <div class="bg-sand h-3.5 w-2/3 rounded" />
                    <div class="bg-sand h-3 w-1/4 rounded" />
                </div>
            </div>
        </div>

        <div
            v-else-if="suggestions.categories.length > 0 || suggestions.products.length > 0"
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
                        class="border-line bg-sand text-ink hover:border-brand-green rounded-full border px-3 py-1.5 text-xs font-medium transition-colors"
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
                            <div class="flex min-w-0 items-center gap-3">
                                <img
                                    v-if="item.image_url"
                                    :src="item.image_url"
                                    :alt="item.name"
                                    width="40"
                                    height="48"
                                    loading="lazy"
                                    decoding="async"
                                    class="bg-sand h-12 w-10 shrink-0 rounded object-cover"
                                />
                                <span class="text-ink truncate text-sm font-medium">{{
                                    item.name
                                }}</span>
                            </div>
                            <span class="text-ink shrink-0 text-sm font-semibold">
                                {{ formatPence(item.price_pence) }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
        </div>

        <div
            v-else-if="hasSearched && searchQuery.trim().length >= 2"
            class="mt-4 rounded-xl bg-[#FBF8F1] p-4 text-center"
        >
            <p class="text-ink text-sm font-medium">No instant matches for “{{ searchQuery }}”</p>
            <p class="mt-1 text-xs text-stone-600">
                Try searching by category or pressing Search to browse all results.
            </p>
        </div>

        <p v-else class="mt-3 text-xs text-stone-600">
            Search across our UK catalogue of clothing, books, handicrafts, and pantry staples. Tip:
            press <kbd class="border-line rounded border px-1 py-0.5 text-[10px]">Ctrl</kbd> +
            <kbd class="border-line rounded border px-1 py-0.5 text-[10px]">K</kbd> anytime.
        </p>
    </UiModal>

    <UiDrawer :open="basketDrawerOpen" title="Your Basket" @close="basketDrawerOpen = false">
        <div v-if="basket && basket.items.length > 0" class="space-y-4">
            <div class="bg-sand rounded-xl p-3.5 text-xs font-medium">
                <p>
                    <template v-if="basket.qualifies_for_free_shipping">
                        You qualify for free standard UK delivery.
                    </template>
                    <template v-else>
                        Add
                        <span class="text-brand-green font-semibold">
                            {{ formatPence(basket.remaining_for_free_shipping_pence) }}
                        </span>
                        more for free UK delivery.
                    </template>
                </p>
                <div class="bg-paper mt-2 h-1.5 w-full overflow-hidden rounded-full">
                    <div
                        class="bg-brand-green h-full transition-[width] duration-300 ease-out"
                        :style="{ width: `${freeDeliveryProgress}%` }"
                    />
                </div>
            </div>

            <ul class="divide-line divide-y">
                <li
                    v-for="item in basket.items"
                    :key="item.id"
                    :class="[
                        'flex items-start justify-between gap-3 py-3.5 transition-opacity',
                        busyItemId === item.id ? 'opacity-60' : '',
                    ]"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <img
                            v-if="item.image_url"
                            :src="item.image_url"
                            :alt="item.name"
                            width="48"
                            height="64"
                            loading="lazy"
                            decoding="async"
                            class="bg-sand h-16 w-12 shrink-0 rounded-lg object-cover"
                        />
                        <div class="min-w-0">
                            <Link
                                :href="`/product/${item.slug}`"
                                class="text-ink hover:text-brand-green line-clamp-2 text-sm font-medium"
                                @click="basketDrawerOpen = false"
                            >
                                {{ item.name }}
                            </Link>
                            <p v-if="item.variant_label" class="text-xs text-stone-600">
                                {{ item.variant_label }}
                            </p>
                            <p class="text-ink mt-1 text-xs font-semibold">
                                {{ formatPence(item.unit_price_pence) }}
                            </p>

                            <!-- Inline Quantity Controls -->
                            <div class="mt-2 inline-flex items-center gap-1">
                                <button
                                    type="button"
                                    :disabled="busyItemId === item.id || item.quantity <= 1"
                                    class="border-line bg-paper hover:bg-sand inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border text-stone-700 disabled:opacity-40"
                                    :aria-label="`Decrease quantity for ${item.name}`"
                                    @click="updateDrawerQty(item.id, item.quantity - 1)"
                                >
                                    <Minus class="h-3.5 w-3.5" />
                                </button>
                                <span
                                    class="min-w-[1.75rem] text-center text-xs font-semibold"
                                    aria-live="polite"
                                >
                                    {{ item.quantity }}
                                </span>
                                <button
                                    type="button"
                                    :disabled="
                                        busyItemId === item.id || item.quantity >= item.max_quantity
                                    "
                                    class="border-line bg-paper hover:bg-sand inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-md border text-stone-700 disabled:opacity-40"
                                    :aria-label="`Increase quantity for ${item.name}`"
                                    @click="updateDrawerQty(item.id, item.quantity + 1)"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        :disabled="busyItemId === item.id"
                        class="hover:text-brand-red inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-stone-600 transition-colors disabled:opacity-40"
                        :aria-label="`Remove ${item.name}`"
                        @click="removeDrawerItem(item.id)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </li>
            </ul>
        </div>

        <div v-else class="flex h-full flex-col items-center justify-center py-12 text-center">
            <ShoppingBag class="mb-3 h-10 w-10 text-stone-400" />
            <p class="text-ink font-serif text-lg font-semibold">Your basket is empty</p>
            <p class="mt-1 max-w-xs text-sm text-stone-600">
                Explore our curated Bangladeshi clothing, books, and crafts.
            </p>
            <UiButton href="/shop" class="mt-5" @click="basketDrawerOpen = false">
                Explore catalogue
            </UiButton>
        </div>

        <template v-if="basket && basket.items.length > 0" #footer>
            <div class="space-y-3">
                <div class="flex justify-between text-sm font-semibold">
                    <span>Subtotal</span>
                    <span>{{ formatPence(basket.total_before_shipping_pence) }}</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <UiButton
                        href="/basket"
                        variant="secondary"
                        full-width
                        @click="basketDrawerOpen = false"
                    >
                        View basket
                    </UiButton>
                    <UiButton href="/checkout" full-width @click="basketDrawerOpen = false">
                        Checkout
                    </UiButton>
                </div>
            </div>
        </template>
    </UiDrawer>
</template>
