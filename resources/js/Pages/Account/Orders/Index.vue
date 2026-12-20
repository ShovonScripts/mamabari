<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';
import { formatPence } from '@/Composables/useFormatPrice';

interface OrderSummary {
    number: string;
    status: string;
    status_label: string;
    total_pence: number;
    items_count: number;
    placed_at: string | null;
}

defineProps<{
    orders: { data: OrderSummary[] };
}>();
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
                    class="border-line bg-paper hover:border-brand-green flex flex-wrap items-center justify-between gap-4 rounded-xl border p-5 transition-colors"
                >
                    <div>
                        <p class="text-ink font-semibold">{{ order.number }}</p>
                        <p class="text-xs text-stone-600">
                            Placed {{ order.placed_at }} · {{ order.items_count }} item(s)
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <UiBadge variant="green">{{ order.status_label }}</UiBadge>
                        <span class="text-ink font-semibold">
                            {{ formatPence(order.total_pence) }}
                        </span>
                    </div>
                </Link>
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
