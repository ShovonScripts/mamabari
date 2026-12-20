<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiBreadcrumbs from '@/Components/ui/UiBreadcrumbs.vue';

defineProps<{
    page: {
        title: string;
        slug: string;
        content: string;
        meta_title: string;
        meta_description: string | null;
    };
}>();
</script>

<template>
    <StorefrontLayout>
        <Head :title="page.meta_title">
            <meta
                v-if="page.meta_description"
                name="description"
                :content="page.meta_description"
            />
        </Head>

        <article class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:py-14">
            <UiBreadcrumbs :items="[{ label: 'Home', href: '/' }, { label: page.title }]" />

            <h1 class="text-ink mt-4 font-serif text-3xl font-semibold sm:text-4xl">
                {{ page.title }}
            </h1>

            <!-- eslint-disable-next-line vue/no-v-html -->
            <div
                class="[&_h3]:text-ink mt-6 space-y-4 text-sm leading-relaxed text-stone-600 sm:text-base [&_h3]:mt-6 [&_h3]:font-serif [&_h3]:text-lg [&_h3]:font-semibold [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5"
                v-html="page.content"
            />
        </article>
    </StorefrontLayout>
</template>
