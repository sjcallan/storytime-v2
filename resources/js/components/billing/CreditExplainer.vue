<script setup lang="ts">
import type { PricingCatalog } from '@/types/billing';
import { BookOpen, Image, MessageCircle, Mic, Package } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        pricing: PricingCatalog;
        showPacks?: boolean;
    }>(),
    {
        showPacks: true,
    },
);

const costItems = computed(() => [
    {
        label: 'Chapter written',
        credits: props.pricing.costs.chapter_text,
        icon: BookOpen,
    },
    { label: 'Illustration', credits: props.pricing.costs.image, icon: Image },
    {
        label: 'Character chat reply',
        credits: props.pricing.costs.chat_message,
        icon: MessageCircle,
    },
    {
        label: 'Voice dictation',
        credits: props.pricing.costs.transcription,
        icon: Mic,
    },
]);

function creditLabel(credits: number): string {
    return `${credits} ${credits === 1 ? 'credit' : 'credits'}`;
}
</script>

<template>
    <div
        class="rounded-3xl border border-[#19140020] bg-white/70 p-6 backdrop-blur-sm sm:p-8 dark:border-[#3E3E3A] dark:bg-[#161615]/70"
    >
        <div
            class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="max-w-sm">
                <h3
                    class="text-lg font-semibold text-[#1b1b18] dark:text-[#EDEDEC]"
                >
                    How credits work
                </h3>
                <p class="mt-1 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                    You only pay for what's created. A typical illustrated
                    storybook uses about
                    {{ pricing.credits_per_book }} credits, and anything that
                    fails is never charged.
                </p>
            </div>
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <li
                    v-for="item in costItems"
                    :key="item.label"
                    class="flex flex-col items-center gap-2 rounded-2xl bg-gradient-to-br from-[#fff2f2] to-[#fff9e6] px-4 py-3 text-center dark:from-[#1D0002] dark:to-[#1a0f00]"
                >
                    <component
                        :is="item.icon"
                        class="h-5 w-5 text-[#f53003] dark:text-[#F8B803]"
                    />
                    <span class="text-xs text-[#706f6c] dark:text-[#A1A09A]">{{
                        item.label
                    }}</span>
                    <span
                        class="text-sm font-semibold text-[#1b1b18] dark:text-[#EDEDEC]"
                    >
                        {{ creditLabel(item.credits) }}
                    </span>
                </li>
            </ul>
        </div>

        <div
            v-if="showPacks && pricing.packs.length"
            class="mt-6 flex flex-col gap-3 border-t border-[#19140010] pt-6 sm:flex-row sm:items-center sm:justify-between dark:border-[#3E3E3A20]"
        >
            <p
                class="flex items-center gap-2 text-sm text-[#706f6c] dark:text-[#A1A09A]"
            >
                <Package class="h-4 w-4 text-[#f53003] dark:text-[#F8B803]" />
                Need more? Top up anytime. Pack credits never expire.
            </p>
            <div class="flex flex-wrap gap-2">
                <span
                    v-for="pack in pricing.packs"
                    :key="pack.key"
                    class="rounded-full border border-[#19140020] px-3 py-1 text-xs font-medium text-[#1b1b18] dark:border-[#3E3E3A] dark:text-[#EDEDEC]"
                >
                    {{ pack.name }} · {{ pack.credits }} credits ·
                    {{ pack.price_formatted }}
                </span>
            </div>
        </div>
    </div>
</template>
