<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    loadStripe,
    type Stripe,
    type StripeElements,
    type StripePaymentElement,
} from '@stripe/stripe-js';
import { Lock, ShieldCheck } from 'lucide-vue-next';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiTextarea from '@/Components/ui/UiTextarea.vue';
import UiCheckbox from '@/Components/ui/UiCheckbox.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import { formatPence } from '@/Composables/useFormatPrice';
import { useToast } from '@/Composables/useToast';
import type { BasketSummary } from '@/types/basket';

interface SavedAddress {
    id: number;
    full_name: string;
    line_1: string;
    line_2: string | null;
    city: string;
    county: string | null;
    postcode: string;
    phone: string | null;
    is_default_shipping: boolean;
}

interface ShippingQuote {
    id: number;
    name: string;
    carrier_name: string | null;
    zone_name: string;
    price_pence: number;
    is_free: boolean;
    estimated_min_days: number;
    estimated_max_days: number;
}

const props = defineProps<{
    addresses: SavedAddress[];
    shippingQuotes: ShippingQuote[];
    stripeKey: string;
}>();

const page = usePage<{
    auth: { user: { id: number; name: string; email: string } | null };
    basket: BasketSummary;
    store?: { legal_name?: string; address?: string };
}>();

const toast = useToast();
const basket = computed(() => page.props.basket);
const storeLegalName = computed(() => page.props.store?.legal_name || 'Mamabari Ltd');
const storeAddress = computed(
    () => page.props.store?.address || '14 Brick Lane, London, E1 6RF, United Kingdom',
);

const defaultAddr =
    props.addresses.find((a) => a.is_default_shipping) ?? props.addresses[0] ?? null;

const selectedAddressId = ref<number | null>(defaultAddr?.id ?? null);
const email = ref(page.props.auth.user?.email ?? '');
const fullName = ref(defaultAddr?.full_name ?? page.props.auth.user?.name ?? '');
const line1 = ref(defaultAddr?.line_1 ?? '');
const line2 = ref(defaultAddr?.line_2 ?? '');
const city = ref(defaultAddr?.city ?? '');
const county = ref(defaultAddr?.county ?? '');
const postcode = ref(defaultAddr?.postcode ?? '');
const phone = ref(defaultAddr?.phone ?? '');
const customerNote = ref('');
const marketingConsent = ref(false);
const acceptTerms = ref(false);

const quotes = ref<ShippingQuote[]>(props.shippingQuotes);
const selectedMethodId = ref<number | null>(props.shippingQuotes[0]?.id ?? null);
const loadingQuotes = ref(false);
const submitting = ref(false);
const errors = ref<Record<string, string>>({});

// Stripe Payment Element state
const paymentStep = ref(false);
const pendingOrderNumber = ref<string | null>(null);
const pendingTotalPence = ref<number | null>(null);
const paymentElementRef = ref<HTMLDivElement | null>(null);
const stripeLoading = ref(false);
const paymentProcessing = ref(false);
const stripeError = ref<string | null>(null);
const orderSnapshotItems = ref<BasketSummary['items']>([]);
const orderSnapshotSubtotal = ref(0);
const orderSnapshotDiscount = ref(0);
const orderSnapshotShipping = ref(0);

let stripeInstance: Stripe | null = null;
let stripeElements: StripeElements | null = null;
let paymentElement: StripePaymentElement | null = null;

const selectedQuote = computed(
    () => quotes.value.find((q) => q.id === selectedMethodId.value) ?? null,
);

const grandTotalPence = computed(
    () =>
        pendingTotalPence.value ??
        (basket.value?.total_before_shipping_pence ?? 0) + (selectedQuote.value?.price_pence ?? 0),
);

function selectSavedAddress(addr: SavedAddress): void {
    selectedAddressId.value = addr.id;
    fullName.value = addr.full_name;
    line1.value = addr.line_1;
    line2.value = addr.line_2 ?? '';
    city.value = addr.city;
    county.value = addr.county ?? '';
    postcode.value = addr.postcode;
    phone.value = addr.phone ?? '';
}

let quoteTimer: ReturnType<typeof setTimeout> | null = null;
let quoteAbortController: AbortController | null = null;

watch(postcode, (val) => {
    if (paymentStep.value) return;
    if (quoteTimer) clearTimeout(quoteTimer);
    if (quoteAbortController) {
        quoteAbortController.abort();
        quoteAbortController = null;
    }
    if (val.trim().length < 3) return;

    loadingQuotes.value = true;
    quoteTimer = setTimeout(async () => {
        const controller = new AbortController();
        quoteAbortController = controller;
        try {
            const res = await fetch(
                `/api/v1/shipping/quote?postcode=${encodeURIComponent(val.trim())}`,
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            );
            if (res.ok) {
                const payload = (await res.json()) as { data: ShippingQuote[] };
                quotes.value = payload.data;
                if (
                    quotes.value.length > 0 &&
                    !quotes.value.some((q) => q.id === selectedMethodId.value)
                ) {
                    selectedMethodId.value = quotes.value[0].id;
                } else if (quotes.value.length === 0) {
                    selectedMethodId.value = null;
                }
            }
        } catch {
            // Keep existing quotes if transient network error or abort occurs
        } finally {
            if (quoteAbortController === controller) {
                loadingQuotes.value = false;
                quoteAbortController = null;
            }
        }
    }, 350);
});

onUnmounted(() => {
    if (quoteTimer) clearTimeout(quoteTimer);
    if (quoteAbortController) quoteAbortController.abort();
    if (paymentElement) {
        paymentElement.unmount();
        paymentElement = null;
    }
});

async function mountStripePaymentElement(clientSecret: string): Promise<void> {
    stripeLoading.value = true;
    stripeError.value = null;

    try {
        stripeInstance = await loadStripe(props.stripeKey);
        if (!stripeInstance) {
            stripeError.value = 'Unable to load Stripe payment form. Please refresh and try again.';
            return;
        }

        stripeElements = stripeInstance.elements({
            clientSecret,
            appearance: {
                theme: 'stripe',
                variables: {
                    colorPrimary: '#0B5D3B',
                    colorBackground: '#FFFDF8',
                    colorText: '#1C1917',
                    colorDanger: '#B92B27',
                    fontFamily: 'Inter Variable, Inter, system-ui, sans-serif',
                    borderRadius: '8px',
                },
                rules: {
                    '.Input': {
                        border: '1px solid #E3D5BE',
                        boxShadow: 'none',
                    },
                    '.Input:focus': {
                        borderColor: '#0B5D3B',
                        boxShadow: '0 0 0 1px #0B5D3B',
                    },
                },
            },
        });

        await nextTick();
        if (!paymentElementRef.value) {
            stripeError.value = 'Payment container is not ready. Please try again.';
            return;
        }

        if (paymentElement) {
            paymentElement.unmount();
        }
        paymentElement = stripeElements.create('payment', {
            layout: 'tabs',
        });
        paymentElement.mount(paymentElementRef.value);
    } catch {
        stripeError.value = 'Could not initialise payment form. Please check your connection.';
    } finally {
        stripeLoading.value = false;
    }
}

async function submitCheckout(): Promise<void> {
    if (!selectedMethodId.value) {
        toast.error('Please select a delivery method.');
        return;
    }

    errors.value = {};
    submitting.value = true;

    try {
        // Snapshot basket summary before server clears basket on order creation
        const snapshotItems = [...(basket.value?.items ?? [])];
        const snapshotSubtotal = basket.value?.subtotal_pence ?? 0;
        const snapshotDiscount = basket.value?.discount_pence ?? 0;
        const snapshotShipping = selectedQuote.value?.price_pence ?? 0;

        const csrf =
            document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
        const response = await fetch('/checkout', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                email: email.value,
                shipping_method_id: selectedMethodId.value,
                shipping_address: {
                    full_name: fullName.value,
                    line_1: line1.value,
                    line_2: line2.value || null,
                    city: city.value,
                    county: county.value || null,
                    postcode: postcode.value,
                    phone: phone.value || null,
                },
                customer_note: customerNote.value || null,
                marketing_consent: marketingConsent.value,
                accept_terms: acceptTerms.value,
            }),
        });

        let payload: {
            order_number?: string;
            client_secret?: string;
            total_pence?: number;
            message?: string;
            errors?: Record<string, string[]>;
        } = {};
        try {
            payload = (await response.json()) as typeof payload;
        } catch {
            payload = { message: 'Unexpected server response. Please try again.' };
        }

        if (!response.ok) {
            if (payload.errors) {
                for (const [k, v] of Object.entries(payload.errors)) {
                    errors.value[k] = v[0] ?? 'Invalid value';
                }
            }
            toast.error(payload.message ?? 'Please check your checkout details.');
            return;
        }

        if (payload.order_number && payload.client_secret && props.stripeKey) {
            orderSnapshotItems.value = snapshotItems;
            orderSnapshotSubtotal.value = snapshotSubtotal;
            orderSnapshotDiscount.value = snapshotDiscount;
            orderSnapshotShipping.value = snapshotShipping;
            pendingOrderNumber.value = payload.order_number;
            pendingTotalPence.value = payload.total_pence ?? null;
            paymentStep.value = true;
            await nextTick();
            await mountStripePaymentElement(payload.client_secret);
            return;
        }

        if (payload.order_number) {
            window.location.href = `/checkout/complete?order=${encodeURIComponent(payload.order_number)}`;
        }
    } catch {
        toast.error('Could not reach the server. Please check your connection and try again.');
    } finally {
        submitting.value = false;
    }
}

async function confirmStripePayment(): Promise<void> {
    if (!stripeInstance || !stripeElements || !pendingOrderNumber.value) {
        return;
    }

    paymentProcessing.value = true;
    stripeError.value = null;

    try {
        const returnUrl = `${window.location.origin}/checkout/complete?order=${encodeURIComponent(pendingOrderNumber.value)}`;
        const { error } = await stripeInstance.confirmPayment({
            elements: stripeElements,
            confirmParams: {
                return_url: returnUrl,
                receipt_email: email.value || undefined,
            },
        });

        if (error) {
            stripeError.value =
                error.message ?? 'Payment could not be completed. Please check your card details.';
            toast.error(stripeError.value);
        }
    } catch {
        stripeError.value = 'A network error occurred while confirming payment. Please try again.';
        toast.error(stripeError.value);
    } finally {
        paymentProcessing.value = false;
    }
}

const summaryItems = computed(() =>
    paymentStep.value ? orderSnapshotItems.value : (basket.value?.items ?? []),
);
const summarySubtotal = computed(() =>
    paymentStep.value ? orderSnapshotSubtotal.value : (basket.value?.subtotal_pence ?? 0),
);
const summaryDiscount = computed(() =>
    paymentStep.value ? orderSnapshotDiscount.value : (basket.value?.discount_pence ?? 0),
);
const summaryShipping = computed(() =>
    paymentStep.value ? orderSnapshotShipping.value : (selectedQuote.value?.price_pence ?? null),
);
</script>

<template>
    <StorefrontLayout>
        <Head title="Checkout" />

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <h1 class="text-ink font-serif text-3xl font-semibold">Checkout</h1>

            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Left column -->
                <div class="space-y-8 lg:col-span-7">
                    <!-- Payment Step (Stripe Payment Element) -->
                    <section v-if="paymentStep" class="border-line bg-paper rounded-xl border p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-ink font-serif text-xl font-semibold">
                                Complete secure payment
                            </h2>
                            <span
                                class="bg-brand-green-soft text-brand-green inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                            >
                                <Lock class="h-3.5 w-3.5" />
                                Order {{ pendingOrderNumber }}
                            </span>
                        </div>

                        <p class="mt-2 text-xs text-stone-600">
                            Your order has been reserved. Enter your payment details below to pay
                            <strong>{{ formatPence(grandTotalPence) }}</strong> via Stripe. Cards,
                            Apple Pay, and Google Pay are supported where available.
                        </p>

                        <div v-if="stripeLoading" class="mt-6 space-y-3" aria-live="polite">
                            <div class="bg-sand h-11 w-full animate-pulse rounded-lg" />
                            <div class="grid grid-cols-2 gap-3">
                                <div class="bg-sand h-11 animate-pulse rounded-lg" />
                                <div class="bg-sand h-11 animate-pulse rounded-lg" />
                            </div>
                        </div>

                        <div ref="paymentElementRef" class="mt-6 min-h-[140px]" />

                        <p
                            v-if="stripeError"
                            class="border-brand-red/30 bg-brand-red-soft text-brand-red mt-4 rounded-lg border px-4 py-3 text-sm"
                            role="alert"
                        >
                            {{ stripeError }}
                        </p>

                        <div class="mt-6 space-y-3">
                            <UiButton
                                size="lg"
                                full-width
                                :disabled="stripeLoading"
                                :loading="paymentProcessing"
                                @click="confirmStripePayment"
                            >
                                Pay {{ formatPence(grandTotalPence) }}
                            </UiButton>

                            <p
                                class="flex items-center justify-center gap-1.5 text-xs text-stone-500"
                            >
                                <ShieldCheck class="text-brand-green h-4 w-4" />
                                Encrypted and processed securely by Stripe. We never store your card
                                details.
                            </p>
                        </div>
                    </section>

                    <!-- Order Details Form -->
                    <form v-else class="space-y-8" @submit.prevent="submitCheckout">
                        <!-- 1. Contact & Delivery Address -->
                        <section class="border-line bg-paper rounded-xl border p-6">
                            <h2 class="text-ink font-serif text-xl font-semibold">
                                1. Contact &amp; UK delivery address
                            </h2>

                            <div v-if="addresses.length > 0" class="mt-4 flex flex-wrap gap-2">
                                <button
                                    v-for="addr in addresses"
                                    :key="addr.id"
                                    type="button"
                                    :class="[
                                        'cursor-pointer rounded-lg border px-3 py-2 text-xs font-medium transition-colors',
                                        selectedAddressId === addr.id
                                            ? 'border-brand-green bg-brand-green-soft text-brand-green font-semibold'
                                            : 'border-line bg-sand text-ink hover:border-brand-green',
                                    ]"
                                    @click="selectSavedAddress(addr)"
                                >
                                    {{ addr.full_name }} – {{ addr.postcode }}
                                </button>
                            </div>

                            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <UiInput
                                        v-model="email"
                                        label="Email address (for order confirmation &amp; invoice)"
                                        type="email"
                                        autocomplete="email"
                                        required
                                        :error="errors['email']"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <UiInput
                                        v-model="fullName"
                                        label="Full name"
                                        autocomplete="name"
                                        required
                                        :error="errors['shipping_address.full_name']"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <UiInput
                                        v-model="line1"
                                        label="Address line 1"
                                        autocomplete="address-line1"
                                        required
                                        :error="errors['shipping_address.line_1']"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <UiInput
                                        v-model="line2"
                                        label="Address line 2 (optional)"
                                        autocomplete="address-line2"
                                    />
                                </div>
                                <UiInput
                                    v-model="city"
                                    label="Town / City"
                                    autocomplete="address-level2"
                                    required
                                    :error="errors['shipping_address.city']"
                                />
                                <UiInput
                                    v-model="county"
                                    label="County (optional)"
                                    autocomplete="address-level1"
                                />
                                <UiInput
                                    v-model="postcode"
                                    label="UK Postcode"
                                    placeholder="e.g. E1 6RF"
                                    autocomplete="postal-code"
                                    required
                                    :error="errors['shipping_address.postcode']"
                                />
                                <UiInput
                                    v-model="phone"
                                    label="Phone (for delivery updates)"
                                    autocomplete="tel"
                                />
                            </div>
                        </section>

                        <!-- 2. Delivery Method -->
                        <section class="border-line bg-paper rounded-xl border p-6">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-ink font-serif text-xl font-semibold">
                                    2. Delivery method
                                </h2>
                                <span
                                    v-if="loadingQuotes"
                                    class="text-xs font-medium text-stone-500"
                                >
                                    Updating rates...
                                </span>
                            </div>

                            <div
                                v-if="quotes.length > 0"
                                :class="[
                                    'mt-4 space-y-3 transition-opacity',
                                    loadingQuotes ? 'opacity-60' : '',
                                ]"
                            >
                                <label
                                    v-for="quote in quotes"
                                    :key="quote.id"
                                    :class="[
                                        'flex cursor-pointer items-center justify-between gap-4 rounded-xl border p-4 transition-colors',
                                        selectedMethodId === quote.id
                                            ? 'border-brand-green bg-brand-green-soft/40'
                                            : 'border-line hover:bg-sand',
                                    ]"
                                >
                                    <div class="flex items-start gap-3">
                                        <input
                                            v-model="selectedMethodId"
                                            type="radio"
                                            name="shipping_method"
                                            :value="quote.id"
                                            class="mt-1 accent-[#0B5D3B]"
                                        />
                                        <div>
                                            <p class="text-ink text-sm font-semibold">
                                                {{ quote.name }}
                                            </p>
                                            <p class="text-xs text-stone-600">
                                                {{
                                                    quote.carrier_name
                                                        ? `${quote.carrier_name} · `
                                                        : ''
                                                }}
                                                Est. {{ quote.estimated_min_days }}–{{
                                                    quote.estimated_max_days
                                                }}
                                                working days ({{ quote.zone_name }})
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-ink text-sm font-semibold">
                                        {{
                                            quote.is_free ? 'Free' : formatPence(quote.price_pence)
                                        }}
                                    </span>
                                </label>
                            </div>

                            <p
                                v-else
                                class="border-brand-gold/40 bg-brand-gold-soft mt-4 rounded-lg border p-3 text-sm text-stone-700"
                            >
                                No delivery methods are currently available for this postcode.
                                Please check your postcode and try again.
                            </p>

                            <p
                                v-if="errors['shipping_method_id']"
                                class="text-brand-red mt-2 text-xs"
                            >
                                {{ errors['shipping_method_id'] }}
                            </p>

                            <div class="mt-5">
                                <UiTextarea
                                    v-model="customerNote"
                                    label="Delivery instructions (optional)"
                                    :rows="2"
                                    placeholder="e.g. Leave with neighbour or safe porch"
                                />
                            </div>
                        </section>

                        <!-- 3. Agreement & Continue to Payment -->
                        <section class="border-line bg-paper rounded-xl border p-6">
                            <h2 class="text-ink font-serif text-xl font-semibold">
                                3. Confirm &amp; pay
                            </h2>
                            <p class="mt-2 text-xs leading-relaxed text-stone-600">
                                Sold by {{ storeLegalName }}, {{ storeAddress }}. Under UK Consumer
                                Contracts Regulations, you have 14 days from delivery to cancel and
                                a further 14 days to return eligible items.
                            </p>

                            <div class="mt-4 space-y-2">
                                <UiCheckbox
                                    v-model="marketingConsent"
                                    label="Send me occasional news and seasonal offers (optional)"
                                />
                                <UiCheckbox v-model="acceptTerms">
                                    <span class="text-ink text-sm">
                                        I agree to the
                                        <Link
                                            href="/terms-and-conditions"
                                            class="text-brand-green underline"
                                        >
                                            Terms &amp; Conditions
                                        </Link>
                                        and
                                        <Link
                                            href="/privacy-policy"
                                            class="text-brand-green underline"
                                        >
                                            Privacy Policy </Link
                                        >.
                                    </span>
                                </UiCheckbox>
                                <p v-if="errors['accept_terms']" class="text-brand-red text-xs">
                                    {{ errors['accept_terms'] }}
                                </p>
                            </div>

                            <div class="mt-6">
                                <UiButton
                                    type="submit"
                                    size="lg"
                                    full-width
                                    :disabled="!selectedMethodId"
                                    :loading="submitting"
                                >
                                    {{
                                        stripeKey
                                            ? `Continue to payment (${formatPence(grandTotalPence)})`
                                            : `Place order and pay ${formatPence(grandTotalPence)}`
                                    }}
                                </UiButton>
                            </div>
                        </section>
                    </form>
                </div>

                <!-- Right column: Order Summary -->
                <div class="lg:col-span-5">
                    <div class="border-line bg-paper sticky top-24 rounded-xl border p-6">
                        <h2 class="text-ink font-serif text-xl font-semibold">Order summary</h2>
                        <ul class="divide-line mt-4 divide-y">
                            <li
                                v-for="item in summaryItems"
                                :key="item.id"
                                class="flex items-center justify-between gap-3 py-3 text-sm"
                            >
                                <div>
                                    <p class="text-ink font-medium">
                                        {{ item.name }} × {{ item.quantity }}
                                    </p>
                                    <p v-if="item.variant_label" class="text-xs text-stone-600">
                                        {{ item.variant_label }}
                                    </p>
                                </div>
                                <span class="text-ink font-medium">
                                    {{ formatPence(item.line_total_pence) }}
                                </span>
                            </li>
                        </ul>

                        <dl class="border-line mt-4 space-y-2 border-t pt-4 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-stone-600">Subtotal</dt>
                                <dd>{{ formatPence(summarySubtotal) }}</dd>
                            </div>
                            <div
                                v-if="summaryDiscount > 0"
                                class="text-brand-green flex justify-between"
                            >
                                <dt>Discount</dt>
                                <dd>-{{ formatPence(summaryDiscount) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-stone-600">Delivery</dt>
                                <dd>
                                    {{
                                        summaryShipping !== null
                                            ? summaryShipping === 0
                                                ? 'Free'
                                                : formatPence(summaryShipping)
                                            : '—'
                                    }}
                                </dd>
                            </div>
                            <div
                                class="border-line flex justify-between border-t pt-3 text-base font-semibold"
                            >
                                <dt>Total (incl. VAT)</dt>
                                <dd>{{ formatPence(grandTotalPence) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
