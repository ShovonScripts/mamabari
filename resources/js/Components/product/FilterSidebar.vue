<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { CategorySummary, FilterableAttribute } from '@/types/catalogue';
import UiCheckbox from '@/Components/ui/UiCheckbox.vue';
import UiInput from '@/Components/ui/UiInput.vue';
import UiButton from '@/Components/ui/UiButton.vue';

const props = defineProps<{
    categories: CategorySummary[];
    filterableAttributes: FilterableAttribute[];
    activeCategorySlug?: string | null;
    inStock: boolean;
    onSale: boolean;
    minPrice: string;
    maxPrice: string;
    selectedAttrs: Record<string, string[]>;
}>();

const emit = defineEmits<{
    'update:inStock': [value: boolean];
    'update:onSale': [value: boolean];
    'update:minPrice': [value: string];
    'update:maxPrice': [value: string];
    toggleAttr: [attrSlug: string, valueSlug: string];
    apply: [];
    clear: [];
}>();

function isAttrSelected(attrSlug: string, valueSlug: string): boolean {
    return (props.selectedAttrs[attrSlug] ?? []).includes(valueSlug);
}
</script>

<template>
    <aside class="space-y-6">
        <!-- Categories -->
        <div>
            <h3 class="text-ink font-serif text-base font-semibold">Categories</h3>
            <ul class="mt-3 space-y-1 text-sm">
                <li>
                    <Link
                        href="/shop"
                        :class="[
                            'flex min-h-[38px] items-center rounded-lg px-3 py-1.5 transition-colors',
                            !activeCategorySlug
                                ? 'bg-[#1E104A] font-semibold text-[#FFFDF8]'
                                : 'hover:bg-sand hover:text-ink text-stone-600',
                        ]"
                    >
                        All products
                    </Link>
                </li>
                <li v-for="cat in categories" :key="cat.slug">
                    <Link
                        :href="`/category/${cat.slug}`"
                        :class="[
                            'flex min-h-[38px] items-center rounded-lg px-3 py-1.5 transition-colors',
                            activeCategorySlug === cat.slug
                                ? 'bg-brand-green font-semibold text-white'
                                : 'hover:bg-sand hover:text-ink text-stone-600',
                        ]"
                    >
                        {{ cat.name }}
                    </Link>
                    <ul
                        v-if="cat.children && cat.children.length > 0"
                        class="border-line mt-1 ml-3 space-y-0.5 border-l pl-2"
                    >
                        <li v-for="child in cat.children" :key="child.slug">
                            <Link
                                :href="`/category/${child.slug}`"
                                :class="[
                                    'flex min-h-[34px] items-center rounded-md px-2.5 py-1 text-xs transition-colors',
                                    activeCategorySlug === child.slug
                                        ? 'bg-brand-green-soft text-brand-green font-semibold'
                                        : 'hover:bg-sand hover:text-ink text-stone-600',
                                ]"
                            >
                                {{ child.name }}
                            </Link>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>

        <hr class="border-line" />

        <!-- Availability & Sale -->
        <div class="space-y-2">
            <h3 class="text-ink font-serif text-base font-semibold">Availability</h3>
            <div class="flex flex-col gap-1 pt-1">
                <UiCheckbox
                    :model-value="inStock"
                    label="In stock only"
                    @update:model-value="
                        emit('update:inStock', $event);
                        emit('apply');
                    "
                />
                <UiCheckbox
                    :model-value="onSale"
                    label="On sale"
                    @update:model-value="
                        emit('update:onSale', $event);
                        emit('apply');
                    "
                />
            </div>
        </div>

        <hr class="border-line" />

        <!-- Price Range -->
        <div>
            <h3 class="text-ink font-serif text-base font-semibold">Price range (£)</h3>
            <form class="mt-3 space-y-2.5" @submit.prevent="emit('apply')">
                <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                    <UiInput
                        :model-value="minPrice"
                        type="number"
                        min="0"
                        step="1"
                        placeholder="Min"
                        aria-label="Minimum price in pounds"
                        @update:model-value="emit('update:minPrice', $event)"
                    />
                    <span class="text-stone-400">–</span>
                    <UiInput
                        :model-value="maxPrice"
                        type="number"
                        min="0"
                        step="1"
                        placeholder="Max"
                        aria-label="Maximum price in pounds"
                        @update:model-value="emit('update:maxPrice', $event)"
                    />
                </div>
                <UiButton type="submit" size="sm" variant="secondary" full-width>
                    Apply price
                </UiButton>
            </form>
        </div>

        <!-- Attributes -->
        <template v-for="attr in filterableAttributes" :key="attr.slug">
            <div v-if="attr.values.length > 0">
                <hr class="border-line mb-6" />
                <h3 class="text-ink font-serif text-base font-semibold">
                    {{ attr.name }}
                </h3>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        v-for="val in attr.values"
                        :key="val.slug"
                        type="button"
                        :class="[
                            'inline-flex min-h-[36px] cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition-colors',
                            isAttrSelected(attr.slug, val.slug)
                                ? 'border-[#1E104A] bg-[#1E104A] text-[#FFFDF8]'
                                : 'border-line bg-sand/70 text-ink hover:border-brand-gold',
                        ]"
                        @click="
                            emit('toggleAttr', attr.slug, val.slug);
                            emit('apply');
                        "
                    >
                        <span
                            v-if="val.colour_hex"
                            class="h-3.5 w-3.5 rounded-full border border-black/15 shadow-2xs"
                            :style="{ backgroundColor: val.colour_hex }"
                            aria-hidden="true"
                        />
                        {{ val.value }}
                    </button>
                </div>
            </div>
        </template>

        <hr class="border-line" />

        <UiButton variant="ghost" size="sm" full-width @click="emit('clear')">
            Clear all filters
        </UiButton>
    </aside>
</template>
