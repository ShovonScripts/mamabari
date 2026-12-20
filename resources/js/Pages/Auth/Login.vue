<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiCheckbox from '@/Components/ui/UiCheckbox.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Sign in" />

        <div class="mx-auto max-w-md px-4 py-12 sm:py-16">
            <div class="border-line bg-paper rounded-xl border p-6 shadow-xs sm:p-8">
                <h1 class="text-ink font-serif text-2xl font-semibold">Sign in to Mamabari</h1>
                <p class="mt-1.5 text-sm text-stone-600">
                    Access your orders, saved addresses, and wishlist.
                </p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <UiInput
                        v-model="form.email"
                        label="Email address"
                        type="email"
                        autocomplete="email"
                        required
                        :error="form.errors.email"
                    />

                    <UiInput
                        v-model="form.password"
                        label="Password"
                        type="password"
                        autocomplete="current-password"
                        required
                        :error="form.errors.password"
                    />

                    <div class="flex items-center justify-between">
                        <UiCheckbox v-model="form.remember" label="Remember me" />
                        <Link
                            href="/forgot-password"
                            class="text-brand-green text-sm font-medium hover:underline"
                        >
                            Forgot password?
                        </Link>
                    </div>

                    <UiButton type="submit" full-width :loading="form.processing">Sign in</UiButton>
                </form>

                <p class="mt-6 text-center text-sm text-stone-600">
                    New to Mamabari?
                    <Link href="/register" class="text-brand-green font-medium hover:underline">
                        Create an account
                    </Link>
                </p>
            </div>
        </div>
    </StorefrontLayout>
</template>
