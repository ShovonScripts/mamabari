<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiCheckbox from '@/Components/ui/UiCheckbox.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const props = defineProps<{
    addressesCount: number;
    wishlistCount: number;
    profile?: {
        name: string;
        email: string;
        phone: string;
        marketing_opt_in: boolean;
    } | null;
}>();

const page = usePage<{
    auth: { user: { id: number; name: string; email: string } };
}>();

const form = useForm({
    name: props.profile?.name ?? page.props.auth.user.name,
    phone: props.profile?.phone ?? '',
    marketing_opt_in: props.profile?.marketing_opt_in ?? false,
});

function updateProfile(): void {
    form.patch('/account/profile', { preserveScroll: true });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="My Account" />

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-ink font-serif text-3xl font-semibold">My Account</h1>
                    <p class="mt-1 text-sm text-stone-600">
                        Signed in as {{ props.profile?.email ?? page.props.auth.user.email }}
                    </p>
                </div>
                <UiButton variant="secondary" @click="router.post('/logout')">Sign out</UiButton>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Account Nav -->
                <nav aria-label="Account navigation" class="space-y-1.5 lg:col-span-3">
                    <Link
                        href="/account"
                        class="bg-brand-green-soft text-brand-green block rounded-lg px-4 py-2.5 text-sm font-medium"
                    >
                        Overview &amp; Profile
                    </Link>
                    <Link
                        href="/account/orders"
                        class="text-ink hover:bg-paper block rounded-lg px-4 py-2.5 text-sm font-medium transition-colors"
                    >
                        My Orders
                    </Link>
                    <Link
                        href="/account/addresses"
                        class="text-ink hover:bg-paper block rounded-lg px-4 py-2.5 text-sm font-medium transition-colors"
                    >
                        Addresses ({{ addressesCount }})
                    </Link>
                    <Link
                        href="/wishlist"
                        class="text-ink hover:bg-paper block rounded-lg px-4 py-2.5 text-sm font-medium transition-colors"
                    >
                        Wishlist ({{ wishlistCount }})
                    </Link>
                    <a
                        href="/account/export-data"
                        class="text-ink hover:bg-paper block rounded-lg px-4 py-2.5 text-sm font-medium transition-colors"
                    >
                        Download my data (GDPR)
                    </a>
                </nav>

                <!-- Profile Form -->
                <div class="border-line bg-paper rounded-xl border p-6 lg:col-span-9">
                    <h2 class="text-ink font-serif text-xl font-semibold">Profile details</h2>
                    <form class="mt-5 max-w-lg space-y-4" @submit.prevent="updateProfile">
                        <UiInput
                            v-model="form.name"
                            label="Full name"
                            autocomplete="name"
                            required
                            :error="form.errors.name"
                        />
                        <UiInput
                            v-model="form.phone"
                            label="UK phone number (optional)"
                            autocomplete="tel"
                            :error="form.errors.phone"
                        />
                        <UiCheckbox
                            v-model="form.marketing_opt_in"
                            label="Receive email updates on new arrivals and offers"
                        />
                        <UiButton type="submit" :loading="form.processing">Save changes</UiButton>
                    </form>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
