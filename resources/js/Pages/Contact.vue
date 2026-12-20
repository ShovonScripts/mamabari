<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import StorefrontLayout from '@/Layouts/StorefrontLayout.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiTextarea from '@/Components/ui/UiTextarea.vue';
import UiButton from '@/Components/ui/UiButton.vue';

defineProps<{
    storeEmail: string;
    storePhone: string;
    storeAddress: string;
}>();

const form = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
    website: '', // honeypot
});

function submit(): void {
    form.post('/contact', {
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <StorefrontLayout>
        <Head title="Contact Us" />

        <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:py-14">
            <h1 class="text-ink font-serif text-3xl font-semibold sm:text-4xl">Contact us</h1>
            <p class="mt-2 max-w-xl text-sm text-stone-600">
                Questions about an order, sizing, or delivery across the UK? Send us a message and
                our London team will reply within 1 working day.
            </p>

            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <form
                    class="border-line bg-paper space-y-4 rounded-xl border p-6 lg:col-span-7"
                    @submit.prevent="submit"
                >
                    <input
                        v-model="form.website"
                        type="text"
                        name="website"
                        tabindex="-1"
                        autocomplete="off"
                        class="hidden"
                        aria-hidden="true"
                    />
                    <UiInput
                        v-model="form.name"
                        label="Your name"
                        required
                        :error="form.errors.name"
                    />
                    <UiInput
                        v-model="form.email"
                        label="Email address"
                        type="email"
                        required
                        :error="form.errors.email"
                    />
                    <UiInput
                        v-model="form.subject"
                        label="Subject"
                        required
                        :error="form.errors.subject"
                    />
                    <UiTextarea
                        v-model="form.message"
                        label="Message"
                        :rows="5"
                        required
                        :error="form.errors.message"
                    />
                    <UiButton type="submit" :loading="form.processing">Send message</UiButton>
                </form>

                <div
                    class="border-line bg-paper space-y-4 rounded-xl border p-6 text-sm lg:col-span-5"
                >
                    <h2 class="text-ink font-serif text-xl font-semibold">Mamabari UK</h2>
                    <div>
                        <p class="text-ink font-medium">Email</p>
                        <p class="text-stone-600">{{ storeEmail }}</p>
                    </div>
                    <div v-if="storePhone">
                        <p class="text-ink font-medium">Phone</p>
                        <p class="text-stone-600">{{ storePhone }}</p>
                    </div>
                    <div v-if="storeAddress">
                        <p class="text-ink font-medium">Address</p>
                        <p class="text-stone-600">{{ storeAddress }}</p>
                    </div>
                </div>
            </div>
        </div>
    </StorefrontLayout>
</template>
