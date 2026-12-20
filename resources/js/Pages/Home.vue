<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
</script>

<template>
    <StorefrontLayout>
        <Head title="Bangladeshi Craft, Clothing &amp; Books in the UK" />

        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-24">
            <div class="max-w-2xl">
                <UiBadge variant="gold">UK Boutique · Dispatched from London</UiBadge>
                <h1
                    class="text-ink mt-4 font-serif text-4xl font-semibold tracking-tight sm:text-5xl"
                >
                    Bangladeshi heritage, curated for modern UK homes.
                </h1>
                <p class="mt-5 text-base leading-relaxed text-stone-600 sm:text-lg">
                    Discover handwoven Jamdani sarees, breathable cotton Panjabis, Bengali and
                    English literature, terracotta crafts, and Sylheti teas — all held in UK stock.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link href="/shop">
                        <UiButton size="lg">Explore the catalogue</UiButton>
                    </Link>
                    <Link href="/about">
                        <UiButton variant="secondary" size="lg">Our story</UiButton>
                    </Link>
                </div>
            </div>
        </section>
    </StorefrontLayout>
</template>
