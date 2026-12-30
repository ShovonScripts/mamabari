<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiTextarea from '@/Components/ui/UiTextarea.vue';
import { formatPence } from '@/Composables/useFormatPrice';

const props = defineProps<{
    order: {
        number: string;
        status_label: string;
        placed_at: string | null;
        subtotal_pence: number;
        discount_pence: number;
        shipping_pence: number;
        tax_pence: number;
        total_pence: number;
        shipping_method_name: string | null;
        items: {
            id: number;
            name: string;
            variant_label: string | null;
            quantity: number;
            total_pence: number;
        }[];
        shipments: {
            id: number;
            carrier: string;
            tracking_number: string | null;
            tracking_url: string | null;
        }[];
        timeline: { status: string; note: string | null; created_at: string | null }[];
        has_invoice: boolean;
        can_request_return?: boolean;
        active_return?: {
            id: number;
            status: string;
            status_label: string;
            reason: string;
        } | null;
    };
}>();

const showReturnForm = ref(false);
const returnForm = useForm({
    reason: '',
    customer_comment: '',
});

function submitReturn(): void {
    returnForm.post(`/account/orders/${props.order.number}/returns`, {
        preserveScroll: true,
        onSuccess: () => {
            returnForm.reset();
            showReturnForm.value = false;
        },
    });
}
</script>

<template>
    <StorefrontLayout>
        <Head :title="`Order ${order.number}`" />

        <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
            <Link
                href="/account/orders"
                class="text-brand-green text-sm font-medium hover:underline"
            >
                &larr; Back to My Orders
            </Link>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-ink font-serif text-3xl font-semibold">
                        Order {{ order.number }}
                    </h1>
                    <p class="text-sm text-stone-600">Placed {{ order.placed_at }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <UiBadge variant="green">{{ order.status_label }}</UiBadge>
                    <a
                        v-if="order.has_invoice"
                        :href="`/account/orders/${order.number}/invoice`"
                        class="border-line bg-paper text-ink hover:bg-sand inline-flex min-h-[38px] items-center justify-center rounded-lg border px-3.5 py-1.5 text-sm font-medium transition-colors"
                    >
                        Download Invoice PDF
                    </a>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <div class="border-line bg-paper rounded-xl border p-6">
                        <h2 class="text-ink font-serif text-lg font-semibold">Items</h2>
                        <ul class="divide-line mt-4 divide-y text-sm">
                            <li
                                v-for="item in order.items"
                                :key="item.id"
                                class="flex justify-between py-3"
                            >
                                <div>
                                    <p class="text-ink font-medium">{{ item.name }}</p>
                                    <p class="text-xs text-stone-600">
                                        Qty: {{ item.quantity }}
                                        <template v-if="item.variant_label">
                                            · {{ item.variant_label }}
                                        </template>
                                    </p>
                                </div>
                                <span class="font-semibold">{{
                                    formatPence(item.total_pence)
                                }}</span>
                            </li>
                        </ul>
                    </div>

                    <div
                        v-if="order.shipments.length > 0"
                        class="border-line bg-paper rounded-xl border p-6"
                    >
                        <h2 class="text-ink font-serif text-lg font-semibold">Tracking</h2>
                        <ul class="mt-3 space-y-2 text-sm">
                            <li v-for="s in order.shipments" :key="s.id">
                                <strong>{{ s.carrier }}</strong>
                                <template v-if="s.tracking_number">
                                    · {{ s.tracking_number }}</template
                                >
                                <a
                                    v-if="s.tracking_url"
                                    :href="s.tracking_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-brand-green ml-2 underline"
                                >
                                    Track parcel
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div
                        v-if="order.active_return || order.can_request_return"
                        class="border-line bg-paper rounded-xl border p-6"
                    >
                        <div
                            v-if="order.active_return"
                            class="flex flex-wrap items-center justify-between gap-3"
                        >
                            <div>
                                <h2 class="text-ink font-serif text-lg font-semibold">
                                    Return request in progress
                                </h2>
                                <p class="mt-1 text-sm text-stone-600">
                                    Reason: {{ order.active_return.reason }}
                                </p>
                            </div>
                            <UiBadge variant="gold">
                                {{ order.active_return.status_label }}
                            </UiBadge>
                        </div>

                        <template v-else>
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="text-ink font-serif text-lg font-semibold">
                                    Need to return an item?
                                </h2>
                                <UiButton
                                    variant="secondary"
                                    size="sm"
                                    @click="showReturnForm = !showReturnForm"
                                >
                                    {{ showReturnForm ? 'Cancel' : 'Request return' }}
                                </UiButton>
                            </div>
                            <form
                                v-if="showReturnForm"
                                class="mt-4 space-y-3"
                                @submit.prevent="submitReturn"
                            >
                                <UiInput
                                    v-model="returnForm.reason"
                                    label="Reason for return"
                                    placeholder="e.g. Size did not fit, changed mind"
                                    required
                                    :error="returnForm.errors.reason"
                                />
                                <UiTextarea
                                    v-model="returnForm.customer_comment"
                                    label="Additional details (optional)"
                                    :rows="2"
                                />
                                <UiButton type="submit" :loading="returnForm.processing">
                                    Submit return request
                                </UiButton>
                            </form>
                        </template>
                    </div>
                </div>

                <div class="space-y-6 lg:col-span-4">
                    <div class="border-line bg-paper rounded-xl border p-6 text-sm">
                        <h2 class="text-ink font-serif text-lg font-semibold">Summary</h2>
                        <dl class="mt-4 space-y-2">
                            <div class="flex justify-between">
                                <dt class="text-stone-600">Subtotal</dt>
                                <dd>{{ formatPence(order.subtotal_pence) }}</dd>
                            </div>
                            <div
                                v-if="order.discount_pence > 0"
                                class="text-brand-green flex justify-between"
                            >
                                <dt>Discount</dt>
                                <dd>-{{ formatPence(order.discount_pence) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-stone-600">Delivery</dt>
                                <dd>{{ formatPence(order.shipping_pence) }}</dd>
                            </div>
                            <div class="flex justify-between text-xs text-stone-600">
                                <dt>Included VAT</dt>
                                <dd>{{ formatPence(order.tax_pence) }}</dd>
                            </div>
                            <div
                                class="border-line flex justify-between border-t pt-3 font-semibold"
                            >
                                <dt>Total</dt>
                                <dd>{{ formatPence(order.total_pence) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="border-line bg-paper rounded-xl border p-6">
                        <h2 class="text-ink font-serif text-lg font-semibold">Timeline</h2>
                        <ol class="mt-4 space-y-3 text-xs">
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
        </div>
    </StorefrontLayout>
</template>
