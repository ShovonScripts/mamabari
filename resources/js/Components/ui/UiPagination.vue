<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

defineProps<{
    links: PaginationLink[];
}>();
</script>

<template>
    <nav v-if="links.length > 3" aria-label="Pagination" class="flex justify-center">
        <ul class="flex flex-wrap items-center gap-1.5">
            <li v-for="(link, idx) in links" :key="idx">
                <span
                    v-if="!link.url"
                    class="border-line inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border px-3 text-sm text-stone-400"
                >
                    {{
                        link.label
                            .replace('&laquo; Previous', 'Previous')
                            .replace('Next &raquo;', 'Next')
                    }}
                </span>
                <Link
                    v-else
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    :class="[
                        'inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg border px-3 text-sm font-medium transition-colors',
                        link.active
                            ? 'border-brand-green bg-brand-green text-white'
                            : 'border-line bg-paper text-ink hover:bg-sand',
                    ]"
                >
                    {{
                        link.label
                            .replace('&laquo; Previous', 'Previous')
                            .replace('Next &raquo;', 'Next')
                    }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
