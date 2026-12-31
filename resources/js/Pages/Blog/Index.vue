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
        <meta
            name="description"
            content="Bengali food culture, recipes, grocery guides, and stories from our UK community."
        />
    </Head>

    <StorefrontLayout>
        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="border-ink-100 mb-8 border-b pb-6">
                <p class="text-jamdani-700 text-xs font-semibold tracking-wider uppercase">
                    Mamabari Journal
                </p>
                <h1 class="text-ink-900 mt-2 font-serif text-3xl font-semibold sm:text-4xl">
                    Stories, Recipes &amp; Guides
                </h1>
                <p class="text-ink-600 mt-2 max-w-2xl text-sm">
                    Explore Bengali culinary traditions, pantry staples, and shopping guides curated
                    for households across the UK.
                </p>

                <div v-if="categories.length" class="mt-5 flex flex-wrap gap-2">
                    <Link
                        href="/blog"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-medium transition"
                        :class="
                            !activeCategory
                                ? 'border-jamdani-700 bg-jamdani-700 text-white'
                                : 'border-ink-200 text-ink-700 hover:border-jamdani-600 bg-white'
                        "
                    >
                        All Articles
                    </Link>
                    <Link
                        v-for="cat in categories"
                        :key="cat"
                        :href="`/blog?category=${encodeURIComponent(cat)}`"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-medium transition"
                        :class="
                            activeCategory === cat
                                ? 'border-jamdani-700 bg-jamdani-700 text-white'
                                : 'border-ink-200 text-ink-700 hover:border-jamdani-600 bg-white'
                        "
                    >
                        {{ cat }}
                    </Link>
                </div>
            </div>

            <div v-if="posts.data.length" class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="post in posts.data"
                    :key="post.id"
                    class="group border-ink-100 hover:border-jamdani-200 flex flex-col overflow-hidden rounded-xl border bg-white transition hover:shadow-sm"
                >
                    <Link
                        :href="`/blog/${post.slug}`"
                        class="bg-ink-50 block aspect-[16/10] overflow-hidden"
                    >
                        <img
                            v-if="post.featured_image"
                            :src="post.featured_image"
                            :alt="post.title"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                        />
                        <div
                            v-else
                            class="bg-jamdani-50 text-jamdani-700 flex h-full w-full items-center justify-center font-serif text-lg"
                        >
                            Mamabari
                        </div>
                    </Link>
                    <div class="flex flex-1 flex-col p-5">
                        <p
                            class="text-jamdani-700 text-[11px] font-semibold tracking-wider uppercase"
                        >
                            {{ post.category }}
                        </p>
                        <Link
                            :href="`/blog/${post.slug}`"
                            class="text-ink-900 group-hover:text-jamdani-800 mt-2 font-serif text-xl font-semibold"
                        >
                            {{ post.title }}
                        </Link>
                        <p
                            v-if="post.excerpt"
                            class="text-ink-600 mt-2 line-clamp-3 text-sm leading-relaxed"
                        >
                            {{ post.excerpt }}
                        </p>
                        <div
                            class="text-ink-500 mt-auto flex items-center justify-between pt-4 text-xs"
                        >
                            <span>{{ post.author_name || 'Mamabari Editorial' }}</span>
                            <span>{{ post.published_at || '' }}</span>
                        </div>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="border-ink-200 rounded-xl border border-dashed bg-white p-12 text-center"
            >
                <h2 class="text-ink-900 font-serif text-xl font-semibold">
                    No articles published yet
                </h2>
                <p class="text-ink-600 mt-2 text-sm">
                    Check back soon for Bengali recipes, product stories, and grocery guides.
                </p>
                <Link
                    href="/shop"
                    class="bg-jamdani-700 hover:bg-jamdani-800 mt-5 inline-flex rounded-lg px-5 py-2.5 text-sm font-medium text-white"
                >
                    Browse the Shop
                </Link>
            </div>

            <nav
                v-if="posts.links.length > 3"
                class="mt-10 flex flex-wrap justify-center gap-1.5"
                aria-label="Pagination"
            >
                <template v-for="(link, idx) in posts.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="rounded-md border px-3 py-1.5 text-xs font-medium transition"
                        :class="
                            link.active
                                ? 'border-jamdani-700 bg-jamdani-700 text-white'
                                : 'border-ink-200 text-ink-700 hover:border-jamdani-600 bg-white'
                        "
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span
                        v-else
                        class="border-ink-100 bg-ink-50 text-ink-400 rounded-md border px-3 py-1.5 text-xs"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </section>
    </StorefrontLayout>
</template>
