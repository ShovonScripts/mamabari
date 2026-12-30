<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

interface BlogPostCard {
    id: number;
    title: string;
    slug: string;
    category: string;
    excerpt: string | null;
    featured_image: string | null;
    author_name: string | null;
    published_at: string | null;
}

defineProps<{
    posts: {
        data: BlogPostCard[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        total: number;
    };
    categories: string[];
    activeCategory: string | null;
}>();
</script>

<template>
    <Head>
        <title>Journal &amp; Guides | Mamabari</title>
        <meta name="description" content="Bengali food culture, recipes, grocery guides, and stories from our UK community." />
    </Head>

    <StorefrontLayout>
        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="mb-8 border-b border-ink-100 pb-6">
                <p class="text-xs font-semibold tracking-wider text-jamdani-700 uppercase">Mamabari Journal</p>
                <h1 class="mt-2 font-serif text-3xl font-semibold text-ink-900 sm:text-4xl">Stories, Recipes &amp; Guides</h1>
                <p class="mt-2 max-w-2xl text-sm text-ink-600">
                    Explore Bengali culinary traditions, pantry staples, and shopping guides curated for households across the UK.
                </p>

                <div v-if="categories.length" class="mt-5 flex flex-wrap gap-2">
                    <Link
                        href="/blog"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-medium transition"
                        :class="!activeCategory ? 'border-jamdani-700 bg-jamdani-700 text-white' : 'border-ink-200 bg-white text-ink-700 hover:border-jamdani-600'"
                    >
                        All Articles
                    </Link>
                    <Link
                        v-for="cat in categories"
                        :key="cat"
                        :href="`/blog?category=${encodeURIComponent(cat)}`"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-medium transition"
                        :class="activeCategory === cat ? 'border-jamdani-700 bg-jamdani-700 text-white' : 'border-ink-200 bg-white text-ink-700 hover:border-jamdani-600'"
                    >
                        {{ cat }}
                    </Link>
                </div>
            </div>

            <div v-if="posts.data.length" class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="post in posts.data"
                    :key="post.id"
                    class="group flex flex-col overflow-hidden rounded-xl border border-ink-100 bg-white transition hover:border-jamdani-200 hover:shadow-sm"
                >
                    <Link :href="`/blog/${post.slug}`" class="block aspect-[16/10] overflow-hidden bg-ink-50">
                        <img
                            v-if="post.featured_image"
                            :src="post.featured_image"
                            :alt="post.title"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                        />
                        <div v-else class="flex h-full w-full items-center justify-center bg-jamdani-50 font-serif text-lg text-jamdani-700">
                            Mamabari
                        </div>
                    </Link>
                    <div class="flex flex-1 flex-col p-5">
                        <p class="text-[11px] font-semibold tracking-wider text-jamdani-700 uppercase">{{ post.category }}</p>
                        <Link :href="`/blog/${post.slug}`" class="mt-2 font-serif text-xl font-semibold text-ink-900 group-hover:text-jamdani-800">
                            {{ post.title }}
                        </Link>
                        <p v-if="post.excerpt" class="mt-2 line-clamp-3 text-sm leading-relaxed text-ink-600">
                            {{ post.excerpt }}
                        </p>
                        <div class="mt-auto flex items-center justify-between pt-4 text-xs text-ink-500">
                            <span>{{ post.author_name || 'Mamabari Editorial' }}</span>
                            <span>{{ post.published_at || '' }}</span>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="rounded-xl border border-dashed border-ink-200 bg-white p-12 text-center">
                <h2 class="font-serif text-xl font-semibold text-ink-900">No articles published yet</h2>
                <p class="mt-2 text-sm text-ink-600">Check back soon for Bengali recipes, product stories, and grocery guides.</p>
                <Link href="/shop" class="mt-5 inline-flex rounded-lg bg-jamdani-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-jamdani-800">
                    Browse the Shop
                </Link>
            </div>

            <nav v-if="posts.links.length > 3" class="mt-10 flex flex-wrap justify-center gap-1.5" aria-label="Pagination">
                <template v-for="(link, idx) in posts.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="rounded-md border px-3 py-1.5 text-xs font-medium transition"
                        :class="link.active ? 'border-jamdani-700 bg-jamdani-700 text-white' : 'border-ink-200 bg-white text-ink-700 hover:border-jamdani-600'"
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span
                        v-else
                        class="rounded-md border border-ink-100 bg-ink-50 px-3 py-1.5 text-xs text-ink-400"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </section>
    </StorefrontLayout>
</template>
