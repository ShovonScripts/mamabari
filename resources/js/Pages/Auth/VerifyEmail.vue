<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiButton from '@/Components/ui/UiButton.vue';

function resend(): void {
    router.post('/email/verification-notification');
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Verify your email" />

        <div class="mx-auto max-w-md px-4 py-12 sm:py-16">
            <div class="border-line bg-paper rounded-xl border p-6 shadow-xs sm:p-8">
                <h1 class="text-ink font-serif text-2xl font-semibold">
                    Verify your email address
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-stone-600">
                    Please click the verification link we sent to your email address before
                    continuing.
                </p>
                <div class="mt-6 flex flex-col gap-3">
                    <UiButton full-width @click="resend">Resend verification email</UiButton>
                    <UiButton variant="ghost" full-width @click="router.post('/logout')">
                        Sign out
                    </UiButton>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
