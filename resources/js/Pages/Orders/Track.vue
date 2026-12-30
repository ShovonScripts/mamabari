<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ExternalLink, Truck } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import { formatPence } from '@/Composables/useFormatPrice';

defineProps<{
    order: {
        number: string;
        status_label: string;
        placed_at: string | null;
        total_pence: number;
        shipments: {
            id: number;
            carrier: string;
            tracking_number: string | null;
            tracking_url: string | null;
        }[];
        timeline: { status: string; note: string | null; created_at: string | null }[];
    } | null;
    notFound?: boolean;
}>();

const form = useForm({
    order_number: '',
    email: '',
});

function submit(): void {
    form.post('/track-order');
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Track Your Order" />

        <div class="mx-auto max-w-xl px-4 py-12 sm:py-16">
            <div class="border-line bg-paper rounded-xl border p-6 sm:p-8">
                <h1 class="text-ink font-serif text-3xl font-semibold">Track your order</h1>
                <p class="mt-2 text-sm text-stone-600">
                    Enter your order number (e.g. MB-2026-000001) and the email address used at
                    checkout.
                </p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <UiInput
                        v-model="form.order_number"
                        label="Order number"
                        placeholder="MB-2026-000001"
                        required
                        :error="form.errors.order_number"
                    />
                    <UiInput
                        v-model="form.email"
                        label="Email address"
                        type="email"
                        autocomplete="email"
                        required
                        :error="form.errors.email"
                    />
                    <UiButton type="submit" full-width :loading="form.processing">
                        Track order
                    </UiButton>
                </form>

                <p v-if="notFound" class="text-brand-red mt-4 text-sm">
                    We could not find an order matching those details. Please double-check and try
                    again.
                </p>

                <div v-if="order" class="border-line mt-8 space-y-6 border-t pt-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-ink font-serif text-xl font-semibold">
                                {{ order.number }}
                            </h2>
                            <p class="text-xs text-stone-600">
                                Placed {{ order.placed_at }} · {{ formatPence(order.total_pence) }}
                            </p>
                        </div>
                        <UiBadge variant="green">{{ order.status_label }}</UiBadge>
                    </div>

                    <div
                        v-if="order.shipments.length > 0"
                        class="border-line bg-sand rounded-xl border p-4"
                    >
                        <p class="text-ink flex items-center gap-2 text-xs font-semibold uppercase">
                            <Truck class="text-brand-green h-4 w-4" />
                            Shipment Tracking
                        </p>
                        <ul class="mt-2.5 space-y-2 text-sm">
                            <li
                                v-for="shipment in order.shipments"
                                :key="shipment.id"
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div>
                                    <span class="text-ink font-medium">{{ shipment.carrier }}</span>
                                    <span
                                        v-if="shipment.tracking_number"
                                        class="ml-2 text-xs text-stone-600"
                                    >
                                        {{ shipment.tracking_number }}
                                    </span>
                                </div>
                                <a
                                    v-if="shipment.tracking_url"
                                    :href="shipment.tracking_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-brand-green inline-flex items-center gap-1 text-xs font-semibold hover:underline"
                                >
                                    Track parcel
                                    <ExternalLink class="h-3.5 w-3.5" />
                                </a>
                            </li>
                        </ul>
                    </div>

                    <ol class="space-y-3 text-xs">
                        <li v-for="(entry, idx) in order.timeline" :key="idx">
                            <p class="text-ink font-semibold capitalize">
                                {{ entry.status.replace('_', ' ') }}
                            </p>
                            <p v-if="entry.note" class="text-stone-600">{{ entry.note }}</p>
                            <p class="text-stone-400">{{ entry.created_at }}</p>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
