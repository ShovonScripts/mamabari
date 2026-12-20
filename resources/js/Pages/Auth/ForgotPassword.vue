<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const form = useForm({
    email: '',
});

function submit(): void {
    form.post('/forgot-password');
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Forgot password" />

        <div class="mx-auto max-w-md px-4 py-12 sm:py-16">
            <div class="border-line bg-paper rounded-xl border p-6 shadow-xs sm:p-8">
                <h1 class="text-ink font-serif text-2xl font-semibold">Reset your password</h1>
                <p class="mt-1.5 text-sm text-stone-600">
                    Enter your email address and we will send you a password reset link.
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
                    <UiButton type="submit" full-width :loading="form.processing">
                        Send reset link
                    </UiButton>
                </form>

                <p class="mt-6 text-center text-sm">
                    <Link href="/login" class="text-brand-green font-medium hover:underline">
                        Back to sign in
                    </Link>
                </p>
            </div>
        </div>
    </StorefrontLayout>
</template>
