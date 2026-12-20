<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

export interface BreadcrumbItem {
    label: string;
    href?: string;
}

defineProps<{
    items: BreadcrumbItem[];
}>();
</script>

<template>
    <nav aria-label="Breadcrumb" class="text-sm text-stone-600">
        <ol class="flex flex-wrap items-center gap-1.5">
            <li v-for="(item, index) in items" :key="item.label" class="flex items-center gap-1.5">
                <ChevronRight v-if="index > 0" class="h-4 w-4 text-stone-400" aria-hidden="true" />
                <Link
                    v-if="item.href && index < items.length - 1"
                    :href="item.href"
                    class="hover:text-brand-green transition-colors"
                >
                    {{ item.label }}
                </Link>
                <span v-else class="text-ink font-medium" aria-current="page">
                    {{ item.label }}
                </span>
            </li>
        </ol>
    </nav>
</template>
