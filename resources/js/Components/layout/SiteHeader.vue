<script setup lang="ts">
import { ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, Search, ShoppingBag, Heart, User } from 'lucide-vue-next';
import UiDrawer from '@/Components/ui/UiDrawer.vue';
import UiModal from '@/Components/ui/UiModal.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const page = usePage<{
    auth: { user: { id: number; name: string; email: string } | null };
}>();

const mobileMenuOpen = ref(false);
const searchModalOpen = ref(false);
const basketDrawerOpen = ref(false);
const searchQuery = ref('');

const navLinks = [
    { label: 'Home', href: '/' },
    { label: 'Clothing', href: '/shop?category=clothing' },
    { label: 'Books', href: '/shop?category=books' },
    { label: 'Handicrafts', href: '/shop?category=handicrafts' },
    { label: 'Pantry', href: '/shop?category=pantry' },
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
            <!-- Mobile menu trigger -->
            <button
                type="button"
                class="text-ink hover:bg-sand inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg lg:hidden"
                aria-label="Open navigation menu"
                @click="mobileMenuOpen = true"
            >
                <Menu class="h-6 w-6" />
            </button>

            <!-- Brand wordmark -->
            <Link href="/" class="flex items-center gap-2.5">
                <span class="text-ink font-serif text-2xl font-semibold tracking-tight sm:text-3xl">
                    Mamabari
                </span>
            </Link>

            <!-- Desktop navigation -->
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

            <!-- Action icons -->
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

    <!-- Mobile navigation drawer -->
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

    <!-- Search modal -->
    <UiModal
        :open="searchModalOpen"
        title="Search Mamabari"
        max-width="lg"
        @close="searchModalOpen = false"
    >
        <form class="flex flex-col gap-3 sm:flex-row" @submit.prevent="searchModalOpen = false">
            <UiInput
                v-model="searchQuery"
                placeholder="Search Jamdani, Panjabi, Bengali books, tea..."
                aria-label="Search query"
            />
            <UiButton type="submit">Search</UiButton>
        </form>
        <p class="mt-3 text-xs text-stone-600">
            Search across our UK catalogue of clothing, books, handicrafts, and pantry staples.
        </p>
    </UiModal>

    <!-- Basket drawer -->
    <UiDrawer :open="basketDrawerOpen" title="Your Basket" @close="basketDrawerOpen = false">
        <div class="flex h-full flex-col items-center justify-center py-12 text-center">
            <ShoppingBag class="mb-3 h-10 w-10 text-stone-400" />
            <p class="text-ink font-serif text-lg font-semibold">Your basket is empty</p>
            <p class="mt-1 max-w-xs text-sm text-stone-600">
                Explore our curated Bangladeshi clothing, books, and crafts.
            </p>
            <UiButton class="mt-5" @click="basketDrawerOpen = false">Continue browsing</UiButton>
        </div>
    </UiDrawer>
</template>
