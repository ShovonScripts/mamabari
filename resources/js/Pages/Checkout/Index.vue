<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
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
}>();

const toast = useToast();
const basket = computed(() => page.props.basket);

const defaultAddr =
    props.addresses.find((a) => a.is_default_shipping) ?? props.addresses[0] ?? null;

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
const submitting = ref(false);
const errors = ref<Record<string, string>>({});

const selectedQuote = computed(
    () => quotes.value.find((q) => q.id === selectedMethodId.value) ?? null,
);

const grandTotalPence = computed(
    () =>
        (basket.value?.total_before_shipping_pence ?? 0) + (selectedQuote.value?.price_pence ?? 0),
);

function selectSavedAddress(addr: SavedAddress): void {
    fullName.value = addr.full_name;
    line1.value = addr.line_1;
    line2.value = addr.line_2 ?? '';
    city.value = addr.city;
    county.value = addr.county ?? '';
    postcode.value = addr.postcode;
    phone.value = addr.phone ?? '';
}

let quoteTimer: ReturnType<typeof setTimeout> | null = null;
watch(postcode, (val) => {
    if (quoteTimer) clearTimeout(quoteTimer);
    if (val.trim().length < 3) return;

    quoteTimer = setTimeout(async () => {
        try {
            const res = await fetch(
                `/api/v1/shipping/quote?postcode=${encodeURIComponent(val.trim())}`,
                { headers: { Accept: 'application/json' } },
            );
            if (res.ok) {
                const payload = (await res.json()) as { data: ShippingQuote[] };
                quotes.value = payload.data;
                if (
                    quotes.value.length > 0 &&
                    !quotes.value.some((q) => q.id === selectedMethodId.value)
                ) {
                    selectedMethodId.value = quotes.value[0].id;
                }
            }
        } catch {
            // Keep existing quotes if transient network error occurs
        }
    }, 350);
});

async function submitCheckout(): Promise<void> {
    if (!selectedMethodId.value) {
        toast.error('Please select a delivery method.');
        return;
    }

    errors.value = {};
    submitting.value = true;

    try {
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

        const payload = (await response.json()) as {
            order_number?: string;
            message?: string;
            errors?: Record<string, string[]>;
        };

        if (!response.ok) {
            if (payload.errors) {
                for (const [k, v] of Object.entries(payload.errors)) {
                    errors.value[k] = v[0] ?? 'Invalid value';
                }
            }
            toast.error(payload.message ?? 'Please check your checkout details.');
            return;
        }

        if (payload.order_number) {
            window.location.href = `/checkout/complete?order=${encodeURIComponent(payload.order_number)}`;
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Checkout" />

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <h1 class="text-ink font-serif text-3xl font-semibold">Checkout</h1>

            <form
                class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12"
                @submit.prevent="submitCheckout"
            >
                <!-- Left column: 3 sections -->
                <div class="space-y-8 lg:col-span-7">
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
                                class="border-line bg-sand text-ink hover:border-brand-green cursor-pointer rounded-lg border px-3 py-1.5 text-xs font-medium"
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
                        <h2 class="text-ink font-serif text-xl font-semibold">
                            2. Delivery method
                        </h2>
                        <div class="mt-4 space-y-3">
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
                                                quote.carrier_name ? `${quote.carrier_name} · ` : ''
                                            }}
                                            Est. {{ quote.estimated_min_days }}–{{
                                                quote.estimated_max_days
                                            }}
                                            working days ({{ quote.zone_name }})
                                        </p>
                                    </div>
                                </div>
                                <span class="text-ink text-sm font-semibold">
                                    {{ quote.is_free ? 'Free' : formatPence(quote.price_pence) }}
                                </span>
                            </label>
                        </div>

                        <div class="mt-5">
                            <UiTextarea
                                v-model="customerNote"
                                label="Delivery instructions (optional)"
                                :rows="2"
                                placeholder="e.g. Leave with neighbour or safe porch"
                            />
                        </div>
                    </section>

                    <!-- 3. Agreement & Payment -->
                    <section class="border-line bg-paper rounded-xl border p-6">
                        <h2 class="text-ink font-serif text-xl font-semibold">
                            3. Confirm &amp; pay
                        </h2>
                        <p class="mt-2 text-xs leading-relaxed text-stone-600">
                            Sold by Mamabari Ltd, 14 Brick Lane, London, E1 6RF. Under UK Consumer
                            Contracts Regulations, you have 14 days from delivery to cancel and a
                            further 14 days to return eligible items.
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
                                    <Link href="/privacy-policy" class="text-brand-green underline">
                                        Privacy Policy </Link
                                    >.
                                </span>
                            </UiCheckbox>
                            <p v-if="errors['accept_terms']" class="text-brand-red text-xs">
                                {{ errors['accept_terms'] }}
                            </p>
                        </div>

                        <div class="mt-6">
                            <UiButton type="submit" size="lg" full-width :loading="submitting">
                                Place order and pay {{ formatPence(grandTotalPence) }}
                            </UiButton>
                        </div>
                    </section>
                </div>

                <!-- Right column: Order Summary -->
                <div class="lg:col-span-5">
                    <div class="border-line bg-paper sticky top-24 rounded-xl border p-6">
                        <h2 class="text-ink font-serif text-xl font-semibold">Order summary</h2>
                        <ul class="divide-line mt-4 divide-y">
                            <li
                                v-for="item in basket.items"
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
                                <dd>{{ formatPence(basket.subtotal_pence) }}</dd>
                            </div>
                            <div
                                v-if="basket.discount_pence > 0"
                                class="text-brand-green flex justify-between"
                            >
                                <dt>Discount</dt>
                                <dd>-{{ formatPence(basket.discount_pence) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-stone-600">Delivery</dt>
                                <dd>
                                    {{
                                        selectedQuote
                                            ? selectedQuote.is_free
                                                ? 'Free'
                                                : formatPence(selectedQuote.price_pence)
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
            </form>
        </div>
    </StorefrontLayout>
</template>
