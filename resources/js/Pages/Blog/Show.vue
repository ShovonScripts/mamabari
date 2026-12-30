<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';

interface BlogPostDetail {
    id: number;
    title: string;
    slug: string;
    category: string;
    tags: string[];
    excerpt: string | null;
    content: string;
    featured_image: string | null;
    author_name: string | null;
    published_at: string | null;
    meta_title: string;
    meta_description: string | null;
}

interface RelatedPost {
    id: number;
    title: string;
    slug: string;
    category: string;
    excerpt: string | null;
    featured_image: string | null;
    published_at: string | null;
}

defineProps<{
    post: BlogPostDetail;
    related: RelatedPost[];
}>();
</script>

<template>
    <Head>
        <title>{{ post.meta_title }} | Mamabari</title>
        <meta v-if="post.meta_description" name="description" :content="post.meta_description" />
    </Head>

    <StorefrontLayout>
        <article class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
            <nav class="mb-6 text-xs text-ink-500">
                <Link href="/" class="hover:text-jamdani-700">Home</Link>
                <span class="mx-2">/</span>
                <Link href="/blog" class="hover:text-jamdani-700">Journal</Link>
                <span class="mx-2">/</span>
                <span class="text-ink-800">{{ post.category }}</span>
            </nav>

            <header class="mb-8">
                <p class="text-xs font-semibold tracking-wider text-jamdani-700 uppercase">{{ post.category }}</p>
                <h1 class="mt-2 font-serif text-3xl font-semibold text-ink-900 sm:text-4xl">{{ post.title }}</h1>
                <p v-if="post.excerpt" class="mt-3 text-base leading-relaxed text-ink-600">{{ post.excerpt }}</p>
                <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-ink-500">
                    <span>By <strong class="text-ink-800">{{ post.author_name || 'Mamabari Editorial' }}</strong></span>
                    <span v-if="post.published_at">{{ post.published_at }}</span>
                </div>
            </header>

            <div v-if="post.featured_image" class="mb-8 overflow-hidden rounded-xl border border-ink-100">
                <img :src="post.featured_image" :alt="post.title" class="max-h-[460px] w-full object-cover" />
            </div>

            <div class="prose prose-sm max-w-none text-ink-800 sm:prose-base" v-html="post.content" />

            <div v-if="post.tags.length" class="mt-8 flex flex-wrap gap-2 border-t border-ink-100 pt-6">
                <span
                    v-for="tag in post.tags"
                    :key="tag"
                    class="rounded-full bg-ink-50 px-3 py-1 text-xs font-medium text-ink-700"
                >
                    #{{ tag }}
                </span>
            </div>
        </article>

        <section v-if="related.length" class="border-t border-ink-100 bg-ink-50/50 py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="mb-6 font-serif text-2xl font-semibold text-ink-900">Related Articles</h2>
                <div class="grid gap-6 sm:grid-cols-3">
                    <Link
                        v-for="item in related"
                        :key="item.id"
                        :href="`/blog/${item.slug}`"
                        class="flex flex-col rounded-xl border border-ink-100 bg-white p-5 transition hover:border-jamdani-200 hover:shadow-sm"
                    >
                        <p class="text-[11px] font-semibold tracking-wider text-jamdani-700 uppercase">{{ item.category }}</p>
                        <h3 class="mt-1.5 font-serif text-lg font-semibold text-ink-900">{{ item.title }}</h3>
                        <p v-if="item.excerpt" class="mt-2 line-clamp-2 text-xs text-ink-600">{{ item.excerpt }}</p>
                        <span class="mt-auto pt-3 text-xs text-ink-400">{{ item.published_at || '' }}</span>
                    </Link>
                </div>
            </div>
        </section>
    </StorefrontLayout>
</template>
