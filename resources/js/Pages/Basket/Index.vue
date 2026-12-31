<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Trash2, ShoppingBag } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiQuantityStepper from '@/Components/ui/UiQuantityStepper.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';
import { formatPence } from '@/Composables/useFormatPrice';
import type { BasketSummary } from '@/types/basket';

defineProps<{
    warnings: string[];
}>();

const page = usePage<{ basket: BasketSummary }>();
const basket = computed(() => page.props.basket);
const updatingItemId = ref<number | null>(null);

const couponForm = useForm({
    code: '',
});

const progressPercent = computed(() => {
    const threshold = basket.value.free_shipping_threshold_pence;
    if (threshold <= 0) return 100;
    return Math.min(100, Math.round((basket.value.total_before_shipping_pence / threshold) * 100));
});

function updateQty(itemId: number, quantity: number): void {
    if (updatingItemId.value !== null) return;
    updatingItemId.value = itemId;
    router.patch(
        `/basket/items/${itemId}`,
        { quantity },
        {
            preserveScroll: true,
            onFinish: () => {
                updatingItemId.value = null;
            },
        },
    );
}

function removeItem(itemId: number): void {
    if (updatingItemId.value !== null) return;
    updatingItemId.value = itemId;
    router.delete(`/basket/items/${itemId}`, {
        preserveScroll: true,
        onFinish: () => {
            updatingItemId.value = null;
        },
    });
}

function applyCoupon(): void {
    couponForm.post('/basket/coupon', {
        preserveScroll: true,
        onSuccess: () => couponForm.reset(),
    });
}

function removeCoupon(): void {
    router.delete('/basket/coupon', { preserveScroll: true });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Your Basket" />

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <h1 class="text-ink font-serif text-3xl font-semibold">Your Basket</h1>

            <!-- Stock / Price Warnings -->
            <div
                v-if="warnings.length > 0"
                class="border-brand-gold/40 bg-brand-gold-soft text-ink mt-4 rounded-xl border p-4 text-sm"
            >
                <ul class="list-disc space-y-1 pl-5">
                    <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
                </ul>
            </div>

            <div v-if="basket.items.length > 0" class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Items -->
                <div class="space-y-4 lg:col-span-8">
                    <!-- Free delivery progress -->
                    <div class="border-line bg-paper rounded-xl border p-4">
                        <p class="text-ink text-sm font-medium">
                            <template v-if="basket.qualifies_for_free_shipping">
                                You qualify for free standard UK delivery.
                            </template>
                            <template v-else>
                                Add
                                <span class="text-brand-green font-semibold">
                                    {{ formatPence(basket.remaining_for_free_shipping_pence) }}
                                </span>
                                more for free standard UK delivery.
                            </template>
                        </p>
                        <div class="bg-sand mt-2.5 h-2 w-full overflow-hidden rounded-full">
                            <div
                                class="bg-brand-green h-full transition-[width] duration-300 ease-out"
                                :style="{ width: `${progressPercent}%` }"
                            />
                        </div>
                    </div>

                    <div
                        v-for="item in basket.items"
                        :key="item.id"
                        :class="[
                            'border-line bg-paper flex flex-col gap-4 rounded-xl border p-4 transition-opacity sm:flex-row sm:items-center sm:justify-between',
                            updatingItemId === item.id ? 'opacity-65' : '',
                        ]"
                    >
                        <div class="flex items-center gap-4">
                            <Link :href="`/product/${item.slug}`" class="shrink-0">
                                <img
                                    v-if="item.image_url"
                                    :src="item.image_url"
                                    :alt="item.name"
                                    width="80"
                                    height="96"
                                    loading="lazy"
                                    decoding="async"
                                    class="bg-sand h-24 w-20 rounded-lg object-cover"
                                />
                                <div
                                    v-else
                                    class="bg-sand flex h-24 w-20 items-center justify-center rounded-lg text-xs text-stone-400"
                                >
                                    No image
                                </div>
                            </Link>
                            <div>
                                <Link
                                    :href="`/product/${item.slug}`"
                                    class="text-ink hover:text-brand-green font-serif text-base font-semibold"
                                >
                                    {{ item.name }}
                                </Link>
                                <p v-if="item.variant_label" class="mt-0.5 text-xs text-stone-600">
                                    {{ item.variant_label }}
                                </p>
                                <p class="text-ink mt-1.5 text-sm font-medium">
                                    {{ formatPence(item.unit_price_pence) }} each
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                            <UiQuantityStepper
                                :model-value="item.quantity"
                                :max="item.max_quantity"
                                :disabled="updatingItemId === item.id"
                                @update:model-value="updateQty(item.id, $event)"
                            />
                            <p class="text-ink min-w-[4.5rem] text-right text-sm font-semibold">
                                {{ formatPence(item.line_total_pence) }}
                            </p>
                            <button
                                type="button"
                                :disabled="updatingItemId === item.id"
                                class="hover:text-brand-red inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg text-stone-600 transition-colors disabled:opacity-40"
                                aria-label="Remove item"
                                @click="removeItem(item.id)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Summary -->
                <div class="lg:col-span-4">
                    <div class="border-line bg-paper rounded-xl border p-6">
                        <h2 class="text-ink font-serif text-xl font-semibold">Order summary</h2>

                        <dl class="mt-4 space-y-2.5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-stone-600">Subtotal</dt>
                                <dd class="text-ink font-medium">
                                    {{ formatPence(basket.subtotal_pence) }}
                                </dd>
                            </div>
                            <div
                                v-if="basket.coupon"
                                class="text-brand-green flex justify-between font-medium"
                            >
                                <dt>Voucher ({{ basket.coupon.code }})</dt>
                                <dd>-{{ formatPence(basket.discount_pence) }}</dd>
                            </div>
                            <div class="border-line flex justify-between border-t pt-3 text-base">
                                <dt class="text-ink font-semibold">Estimated total</dt>
                                <dd class="text-ink font-semibold">
                                    {{ formatPence(basket.total_before_shipping_pence) }}
                                </dd>
                            </div>
                        </dl>

                        <p class="mt-2 text-xs text-stone-600">
                            UK delivery calculated at checkout. Prices include VAT where applicable.
                        </p>

                        <!-- Coupon -->
                        <div class="border-line mt-5 border-t pt-5">
                            <div
                                v-if="basket.coupon"
                                class="bg-brand-green-soft text-brand-green flex items-center justify-between rounded-lg px-3 py-2 text-xs font-medium"
                            >
                                <span>Voucher applied: {{ basket.coupon.code }}</span>
                                <button
                                    type="button"
                                    class="cursor-pointer underline"
                                    @click="removeCoupon"
                                >
                                    Remove
                                </button>
                            </div>
                            <form v-else class="flex gap-2" @submit.prevent="applyCoupon">
                                <UiInput
                                    v-model="couponForm.code"
                                    placeholder="Voucher code"
                                    aria-label="Voucher code"
                                    :error="couponForm.errors.code"
                                />
                                <UiButton
                                    type="submit"
                                    variant="secondary"
                                    :loading="couponForm.processing"
                                >
                                    Apply
                                </UiButton>
                            </form>
                        </div>

                        <UiButton href="/checkout" size="lg" full-width class="mt-6">
                            Proceed to checkout
                        </UiButton>
                    </div>
                </div>
            </div>

            <UiEmptyState
                v-else
                class="mt-8"
                title="Your basket is empty"
                description="Explore our curated Bangladeshi clothing, books, and crafts."
                cta-label="Explore the catalogue"
                cta-href="/shop"
            >
                <template #icon>
                    <ShoppingBag class="h-7 w-7" />
                </template>
            </UiEmptyState>
        </div>
    </StorefrontLayout>
</template>
