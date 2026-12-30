<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, Clock } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import { formatPence } from '@/Composables/useFormatPrice';

const props = defineProps<{
    order: {
        number: string;
        email: string;
        status: string;
        status_label: string;
        payment_status: string;
        subtotal_pence: number;
        discount_pence: number;
        shipping_pence: number;
        tax_pence: number;
        total_pence: number;
        shipping_method_name: string | null;
        items: { id: number; name: string; quantity: number; total_pence: number }[];
        has_invoice: boolean;
    };
}>();

const page = usePage<{ auth: { user: { id: number } | null } }>();
const paymentStatus = ref(props.order.payment_status);
let pollTimer: ReturnType<typeof setInterval> | null = null;
let attempts = 0;
const MAX_ATTEMPTS = 20;

onMounted(() => {
    if (!['succeeded', 'failed', 'cancelled'].includes(paymentStatus.value)) {
        pollTimer = setInterval(async () => {
            attempts++;
            if (attempts > MAX_ATTEMPTS) {
                if (pollTimer) clearInterval(pollTimer);
                return;
            }
            try {
                const res = await fetch(
                    `/checkout/status/${encodeURIComponent(props.order.number)}`,
                    { headers: { Accept: 'application/json' } },
                );
                if (res.ok) {
                    const data = (await res.json()) as { payment_status: string };
                    paymentStatus.value = data.payment_status;
                    if (
                        ['succeeded', 'failed', 'cancelled'].includes(data.payment_status) &&
                        pollTimer
                    ) {
                        clearInterval(pollTimer);
                    }
                }
            } catch {
                // Retry on next poll tick until MAX_ATTEMPTS
            }
        }, 3000);
    }
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <StorefrontLayout>
        <Head :title="`Order ${order.number}`" />

        <div class="mx-auto max-w-2xl px-4 py-12 sm:py-16">
            <div class="border-line bg-paper rounded-xl border p-6 text-center sm:p-10">
                <CheckCircle2
                    v-if="paymentStatus === 'succeeded'"
                    class="text-brand-green mx-auto h-12 w-12"
                />
                <AlertCircle
                    v-else-if="paymentStatus === 'failed' || paymentStatus === 'cancelled'"
                    class="text-brand-red mx-auto h-12 w-12"
                />
                <Clock v-else class="text-brand-gold mx-auto h-12 w-12" />

                <h1 class="text-ink mt-4 font-serif text-3xl font-semibold">
                    {{
                        paymentStatus === 'succeeded'
                            ? 'Thank you for your order'
                            : paymentStatus === 'failed' || paymentStatus === 'cancelled'
                              ? 'Payment could not be completed'
                              : 'Order received – confirming payment'
                    }}
                </h1>

                <p class="mt-2 text-sm text-stone-600">
                    Order number: <strong class="text-ink">{{ order.number }}</strong> ·
                    {{
                        paymentStatus === 'failed' || paymentStatus === 'cancelled'
                            ? 'No charge was taken. Please try again or contact support if needed.'
                            : `Confirmation email will be sent to ${order.email}.`
                    }}
                </p>

                <div class="border-line bg-sand mt-6 rounded-xl border p-5 text-left text-sm">
                    <ul class="divide-line divide-y">
                        <li
                            v-for="item in order.items"
                            :key="item.id"
                            class="flex justify-between py-2"
                        >
                            <span>{{ item.name }} × {{ item.quantity }}</span>
                            <span class="font-medium">{{ formatPence(item.total_pence) }}</span>
                        </li>
                    </ul>
                    <div class="border-line mt-3 flex justify-between border-t pt-3 font-semibold">
                        <span>Total (incl. {{ formatPence(order.tax_pence) }} VAT)</span>
                        <span>{{ formatPence(order.total_pence) }}</span>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <UiButton href="/shop">Continue shopping</UiButton>
                    <UiButton href="/track-order" variant="secondary">Track order</UiButton>
                    <a
                        v-if="order.has_invoice && page.props.auth.user"
                        :href="`/account/orders/${order.number}/invoice`"
                        class="border-line bg-paper text-ink hover:bg-sand inline-flex min-h-[44px] items-center justify-center rounded-lg border px-5 py-2.5 text-sm font-medium transition-colors"
                    >
                        Download VAT Invoice
                    </a>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
