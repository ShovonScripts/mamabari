<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const props = defineProps<{
    token: string;
    email: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Choose a new password" />

        <div class="mx-auto max-w-md px-4 py-12 sm:py-16">
            <div class="border-line bg-paper rounded-xl border p-6 shadow-xs sm:p-8">
                <h1 class="text-ink font-serif text-2xl font-semibold">Choose a new password</h1>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <UiInput
                        v-model="form.email"
                        label="Email address"
                        type="email"
                        required
                        :error="form.errors.email"
                    />
                    <UiInput
                        v-model="form.password"
                        label="New password"
                        type="password"
                        required
                        :error="form.errors.password"
                    />
                    <UiInput
                        v-model="form.password_confirmation"
                        label="Confirm new password"
                        type="password"
                        required
                    />
                    <UiButton type="submit" full-width :loading="form.processing">
                        Update password
                    </UiButton>
                </form>
            </div>
        </div>
    </StorefrontLayout>
</template>
