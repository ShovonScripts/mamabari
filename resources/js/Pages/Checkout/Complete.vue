<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Clock } from 'lucide-vue-next';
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

const paymentStatus = ref(props.order.payment_status);
let pollTimer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    if (paymentStatus.value !== 'succeeded') {
        pollTimer = setInterval(async () => {
            const res = await fetch(`/checkout/status/${encodeURIComponent(props.order.number)}`);
            if (res.ok) {
                const data = (await res.json()) as { payment_status: string };
                paymentStatus.value = data.payment_status;
                if (data.payment_status === 'succeeded' && pollTimer) {
                    clearInterval(pollTimer);
                }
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
                <Clock v-else class="text-brand-gold mx-auto h-12 w-12" />

                <h1 class="text-ink mt-4 font-serif text-3xl font-semibold">
                    {{
                        paymentStatus === 'succeeded'
                            ? 'Thank you for your order'
                            : 'Order received – confirming payment'
                    }}
                </h1>

                <p class="mt-2 text-sm text-stone-600">
                    Order number: <strong class="text-ink">{{ order.number }}</strong> ·
                    Confirmation email will be sent to {{ order.email }}.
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
                    <Link href="/shop">
                        <UiButton>Continue shopping</UiButton>
                    </Link>
                    <Link href="/track-order">
                        <UiButton variant="secondary">Track order</UiButton>
                    </Link>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
