<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiSelect from '@/Components/ui/UiSelect.vue';
import UiCheckbox from '@/Components/ui/UiCheckbox.vue';
import UiButton from '@/Components/ui/UiButton.vue';
import UiBadge from '@/Components/ui/UiBadge.vue';
import UiEmptyState from '@/Components/ui/UiEmptyState.vue';

interface AddressItem {
    id: number;
    type: 'shipping' | 'billing';
    full_name: string;
    line_1: string;
    line_2: string | null;
    city: string;
    county: string | null;
    postcode: string;
    phone: string | null;
    is_default_shipping: boolean;
    is_default_billing: boolean;
}

defineProps<{
    addresses: AddressItem[];
}>();

const showForm = ref(false);

const form = useForm({
    type: 'shipping',
    full_name: '',
    line_1: '',
    line_2: '',
    city: '',
    county: '',
    postcode: '',
    phone: '',
    is_default_shipping: true,
    is_default_billing: false,
});

function submit(): void {
    form.post('/account/addresses', {
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });
}

function removeAddress(id: number): void {
    router.delete(`/account/addresses/${id}`);
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Saved Addresses" />

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <Link
                        href="/account"
                        class="text-brand-green text-sm font-medium hover:underline"
                    >
                        &larr; Back to My Account
                    </Link>
                    <h1 class="text-ink mt-2 font-serif text-3xl font-semibold">Saved Addresses</h1>
                </div>
                <UiButton @click="showForm = !showForm">
                    {{ showForm ? 'Cancel' : 'Add UK address' }}
                </UiButton>
            </div>

            <!-- Add Address Form -->
            <form
                v-if="showForm"
                class="border-line bg-paper mt-6 grid grid-cols-1 gap-4 rounded-xl border p-6 sm:grid-cols-2"
                @submit.prevent="submit"
            >
                <UiSelect
                    v-model="form.type"
                    label="Address type"
                    :options="[
                        { value: 'shipping', label: 'Delivery address' },
                        { value: 'billing', label: 'Billing address' },
                    ]"
                />
                <UiInput
                    v-model="form.full_name"
                    label="Full name"
                    autocomplete="name"
                    required
                    :error="form.errors.full_name"
                />
                <UiInput
                    v-model="form.line_1"
                    label="Address line 1"
                    autocomplete="address-line1"
                    required
                    :error="form.errors.line_1"
                />
                <UiInput
                    v-model="form.line_2"
                    label="Address line 2 (optional)"
                    autocomplete="address-line2"
                    :error="form.errors.line_2"
                />
                <UiInput
                    v-model="form.city"
                    label="Town / City"
                    autocomplete="address-level2"
                    required
                    :error="form.errors.city"
                />
                <UiInput
                    v-model="form.county"
                    label="County (optional)"
                    autocomplete="address-level1"
                    :error="form.errors.county"
                />
                <UiInput
                    v-model="form.postcode"
                    label="UK Postcode"
                    placeholder="e.g. E1 6RF"
                    autocomplete="postal-code"
                    required
                    :error="form.errors.postcode"
                />
                <UiInput
                    v-model="form.phone"
                    label="Phone (optional)"
                    autocomplete="tel"
                    :error="form.errors.phone"
                />
                <div class="flex flex-wrap gap-6 sm:col-span-2">
                    <UiCheckbox
                        v-model="form.is_default_shipping"
                        label="Default delivery address"
                    />
                    <UiCheckbox v-model="form.is_default_billing" label="Default billing address" />
                </div>
                <div class="sm:col-span-2">
                    <UiButton type="submit" :loading="form.processing">Save address</UiButton>
                </div>
            </form>

            <!-- Address List -->
            <div v-if="addresses.length > 0" class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div
                    v-for="addr in addresses"
                    :key="addr.id"
                    class="border-line bg-paper flex flex-col justify-between rounded-xl border p-5"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-ink font-semibold">{{ addr.full_name }}</h2>
                            <UiBadge v-if="addr.is_default_shipping" variant="green">
                                Default delivery
                            </UiBadge>
                            <UiBadge v-if="addr.is_default_billing" variant="gold">
                                Default billing
                            </UiBadge>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed text-stone-600">
                            {{ addr.line_1 }}<br />
                            <template v-if="addr.line_2">{{ addr.line_2 }}<br /></template>
                            {{ addr.city
                            }}<template v-if="addr.county">, {{ addr.county }}</template
                            ><br />
                            {{ addr.postcode }} · United Kingdom
                        </p>
                    </div>
                    <div class="mt-4">
                        <UiButton variant="ghost" size="sm" @click="removeAddress(addr.id)">
                            Remove
                        </UiButton>
                    </div>
                </div>
            </div>

            <UiEmptyState
                v-else-if="!showForm"
                class="mt-8"
                title="No saved addresses yet"
                description="Save a UK delivery address for faster checkout."
            >
                <template #action>
                    <UiButton @click="showForm = true">Add UK address</UiButton>
                </template>
            </UiEmptyState>
        </div>
    </StorefrontLayout>
</template>
