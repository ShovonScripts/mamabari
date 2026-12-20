<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiCheckbox from '@/Components/ui/UiCheckbox.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    marketing_opt_in: false,
});

function submit(): void {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Create an account" />

        <div class="mx-auto max-w-md px-4 py-12 sm:py-16">
            <div class="border-line bg-paper rounded-xl border p-6 shadow-xs sm:p-8">
                <h1 class="text-ink font-serif text-2xl font-semibold">Create your account</h1>
                <p class="mt-1.5 text-sm text-stone-600">
                    Enjoy faster UK checkout and order tracking.
                </p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <UiInput
                        v-model="form.name"
                        label="Full name"
                        autocomplete="name"
                        required
                        :error="form.errors.name"
                    />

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
                        autocomplete="new-password"
                        required
                        :error="form.errors.password"
                    />

                    <UiInput
                        v-model="form.password_confirmation"
                        label="Confirm password"
                        type="password"
                        autocomplete="new-password"
                        required
                    />

                    <UiCheckbox
                        v-model="form.marketing_opt_in"
                        label="Send me occasional news on new arrivals and seasonal offers"
                    />

                    <UiButton type="submit" full-width :loading="form.processing">
                        Create account
                    </UiButton>
                </form>

                <p class="mt-6 text-center text-sm text-stone-600">
                    Already have an account?
                    <Link href="/login" class="text-brand-green font-medium hover:underline">
                        Sign in
                    </Link>
                </p>
            </div>
        </div>
    </StorefrontLayout>
</template>
