<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';
import UiPagination, { type PaginationLink } from '@/Components/ui/UiPagination.vue';
import { formatPence } from '@/Composables/useFormatPrice';

interface OrderSummary {
    number: string;
    status: string;
    status_label: string;
    status_color?: string;
    total_pence: number;
    items_count: number;
    placed_at: string | null;
}

defineProps<{
    orders: {
        data: OrderSummary[];
        links?: PaginationLink[];
    };
}>();

function badgeVariant(color?: string): 'green' | 'gold' | 'red' | 'neutral' {
    switch (color) {
        case 'danger':
            return 'red';
        case 'warning':
            return 'gold';
        case 'gray':
            return 'neutral';
        default:
            return 'green';
    }
}
</script>

<template>
    <StorefrontLayout>
        <Head title="My Orders" />

        <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
            <Link href="/account" class="text-brand-green text-sm font-medium hover:underline">
                &larr; Back to My Account
            </Link>
            <h1 class="text-ink mt-2 font-serif text-3xl font-semibold">My Orders</h1>

            <div v-if="orders.data.length > 0" class="mt-6 space-y-3">
                <Link
                    v-for="order in orders.data"
                    :key="order.number"
                    :href="`/account/orders/${order.number}`"
                    class="border-line bg-paper hover:border-brand-green card-hover-lift flex flex-wrap items-center justify-between gap-4 rounded-xl border p-5"
                >
                    <div>
                        <p class="text-ink font-semibold">{{ order.number }}</p>
                        <p class="text-xs text-stone-600">
                            Placed {{ order.placed_at }} · {{ order.items_count }} item(s)
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <UiBadge :variant="badgeVariant(order.status_color)">
                            {{ order.status_label }}
                        </UiBadge>
                        <span class="text-ink font-semibold">
                            {{ formatPence(order.total_pence) }}
                        </span>
                    </div>
                </Link>

                <div v-if="orders.links && orders.links.length > 3" class="pt-6">
                    <UiPagination :links="orders.links" />
                </div>
            </div>

            <UiEmptyState
                v-else
                class="mt-8"
                title="No orders yet"
                description="Once you place an order, you can track delivery and download VAT invoices here."
                cta-label="Explore catalogue"
                cta-href="/shop"
            />
        </div>
    </StorefrontLayout>
</template>
