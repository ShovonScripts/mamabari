<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const currentYear = new Date().getFullYear();

const newsletterForm = useForm({
    email: '',
    website: '',
});

function subscribe(): void {
    newsletterForm.post('/newsletter', {
        preserveScroll: true,
        onSuccess: () => newsletterForm.reset(),
    });
}
</script>

<template>
    <footer class="border-brand-gold/50 mt-auto border-t bg-[#F3E7D3]">
        <!-- Bespoke Nakshi Kantha decorative strip -->
        <div class="bg-alpona-hero border-brand-gold/40 h-5 w-full border-b" aria-hidden="true" />
        <!-- Bespoke Nakshi Kantha decorative strip -->
        <div class="bg-alpona-hero border-brand-gold/40 h-5 w-full border-b" aria-hidden="true" />
        <!-- Subtle nakshi-kantha inspired geometric divider -->
        <div
            class="border-brand-gold/30 flex h-4 w-full items-center justify-center overflow-hidden border-b bg-[#EFE1C8]"
        >
            <svg
                class="text-brand-terracotta/50 h-4 w-full"
                preserveAspectRatio="none"
                viewBox="0 0 1200 12"
                fill="none"
                aria-hidden="true"
            >
                <pattern id="kantha-stitch" width="24" height="12" patternUnits="userSpaceOnUse">
                    <path d="M0 6L6 1L12 6L6 11L0 6Z" stroke="currentColor" stroke-width="1" />
                    <path
                        d="M12 6H24"
                        stroke="currentColor"
                        stroke-width="1"
                        stroke-dasharray="2 2"
                    />
                </pattern>
                <rect width="1200" height="12" fill="url(#kantha-stitch)" />
            </svg>
        </div>

        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:py-16">
            <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <Link href="/" class="text-ink font-serif text-2xl font-semibold">
                        Mamabari
                    </Link>
                    <p class="mt-3 text-sm leading-relaxed text-stone-600">
                        Curated Bangladeshi heritage, contemporary craft, and literature, stocked in
                        the UK for prompt nationwide delivery.
                    </p>
                    <form class="mt-4 flex gap-2" @submit.prevent="subscribe">
                        <input
                            v-model="newsletterForm.website"
                            type="text"
                            name="website"
                            class="hidden"
                            tabindex="-1"
                            autocomplete="off"
                            aria-hidden="true"
                        />
                        <UiInput
                            v-model="newsletterForm.email"
                            type="email"
                            placeholder="Your email for updates"
                            aria-label="Newsletter email address"
                            required
                        />
                        <UiButton type="submit" size="sm" :loading="newsletterForm.processing">
                            Join
                        </UiButton>
                    </form>
                </div>

                <div>
                    <h3 class="text-ink text-sm font-semibold tracking-wider uppercase">Shop</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li>
                            <Link
                                href="/shop?category=clothing"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Clothing &amp; Sarees
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/shop?category=books"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Books
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/shop?category=handicrafts"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Handicrafts
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/shop?category=pantry"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Pantry &amp; Tea
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-ink text-sm font-semibold tracking-wider uppercase">
                        Customer Care
                    </h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li>
                            <Link
                                href="/delivery-information"
                                class="hover:text-brand-green text-stone-600"
                            >
                                UK Delivery Information
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/returns-policy"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Returns &amp; Refunds
                            </Link>
                        </li>
                        <li>
                            <Link href="/track-order" class="hover:text-brand-green text-stone-600">
                                Track Your Order
                            </Link>
                        </li>
                        <li>
                            <Link href="/contact" class="hover:text-brand-green text-stone-600">
                                Contact Us
                            </Link>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-ink text-sm font-semibold tracking-wider uppercase">Legal</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li>
                            <Link
                                href="/privacy-policy"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Privacy Policy
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/terms-and-conditions"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Terms &amp; Conditions
                            </Link>
                        </li>
                        <li>
                            <Link
                                href="/cookie-policy"
                                class="hover:text-brand-green text-stone-600"
                            >
                                Cookie Policy
                            </Link>
                        </li>
                    </ul>
                </div>
            </div>

            <div
                class="border-line mt-10 flex flex-col items-center justify-between gap-4 border-t pt-8 text-xs text-stone-600 sm:flex-row"
            >
                <p>
                    &copy; {{ currentYear }} Mamabari Ltd. All rights reserved. Prices include UK
                    VAT where applicable.
                </p>
                <p>
                    Crafted by
                    <a
                        href="https://prodo.top/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-brand-green font-medium hover:underline"
                    >
                        Prodo
                    </a>
                    with
                    <a
                        href="https://www.facebook.com/shovon.5271"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-brand-green font-medium hover:underline"
                    >
                        Shovon
                    </a>
                </p>
                <p>United Kingdom · GBP (£)</p>
            </div>
        </div>
    </footer>
</template>
