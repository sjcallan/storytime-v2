<script setup lang="ts">
import type { PricingCatalog, PricingPlan } from '@/types/billing';
import { Link } from '@inertiajs/vue3';
import { Check, Gift, Sparkles } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        pricing: PricingCatalog;
        mode?: 'marketing' | 'billing';
        registerHref?: string;
        currentPlanKey?: string | null;
        processingPlanKey?: string | null;
    }>(),
    {
        mode: 'marketing',
        registerHref: undefined,
        currentPlanKey: null,
        processingPlanKey: null,
    },
);

const emit = defineEmits<{
    select: [planKey: string];
}>();

const showTrialCard = computed(() => props.mode === 'marketing');

const gridColumns = computed(() => {
    const count = props.pricing.plans.length + (showTrialCard.value ? 1 : 0);

    return count >= 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2';
});

const trialFeatures = computed(() => [
    `${props.pricing.trial_credits} free story credits`,
    'Enough for a full illustrated storybook',
    'No credit card required',
    'Keep everything you create',
]);

function planButtonLabel(plan: PricingPlan): string {
    if (props.processingPlanKey === plan.key) {
        return 'Opening secure checkout…';
    }

    if (props.currentPlanKey === plan.key) {
        return 'Your current plan';
    }

    if (props.currentPlanKey) {
        return `Switch to ${plan.name}`;
    }

    return `Choose ${plan.name}`;
}
</script>

<template>
    <div class="grid gap-6 md:grid-cols-2" :class="gridColumns">
        <!-- Free trial -->
        <div
            v-if="showTrialCard"
            class="flex flex-col rounded-3xl border border-[#19140020] bg-white p-8 shadow-lg dark:border-[#3E3E3A] dark:bg-[#161615]"
        >
            <div
                class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-[#F0ACB8] to-[#F3BEC7]"
            >
                <Gift class="h-6 w-6 text-white" />
            </div>
            <h3 class="text-2xl font-bold text-[#1b1b18] dark:text-[#EDEDEC]">
                Free Trial
            </h3>
            <p class="mt-2 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                Try the full Storytime experience on us.
            </p>
            <p class="mt-6 flex items-baseline gap-1">
                <span
                    class="text-4xl font-bold text-[#1b1b18] dark:text-[#EDEDEC]"
                    >$0</span
                >
                <span class="text-sm text-[#706f6c] dark:text-[#A1A09A]"
                    >to start</span
                >
            </p>
            <ul class="mt-6 flex flex-1 flex-col gap-3">
                <li
                    v-for="feature in trialFeatures"
                    :key="feature"
                    class="flex items-start gap-3 text-sm text-[#1b1b18] dark:text-[#EDEDEC]"
                >
                    <Check
                        class="mt-0.5 h-4 w-4 shrink-0 text-[#f53003] dark:text-[#F8B803]"
                    />
                    {{ feature }}
                </li>
            </ul>
            <Link
                v-if="registerHref"
                :href="registerHref"
                class="mt-8 inline-flex items-center justify-center rounded-2xl border-2 border-[#19140020] px-6 py-3 font-semibold text-[#1b1b18] transition-all hover:border-[#f53003] hover:text-[#f53003] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#F8B803] dark:hover:text-[#F8B803]"
            >
                Start free
            </Link>
        </div>

        <!-- Plans -->
        <div
            v-for="plan in pricing.plans"
            :key="plan.key"
            class="relative flex flex-col rounded-3xl transition-all"
            :class="
                plan.highlighted
                    ? 'bg-gradient-to-br from-[#f53003] via-[#F8B803] to-[#F0ACB8] p-[2px] shadow-2xl'
                    : 'border border-[#19140020] bg-white p-8 shadow-lg dark:border-[#3E3E3A] dark:bg-[#161615]'
            "
        >
            <div
                class="flex h-full flex-col"
                :class="
                    plan.highlighted
                        ? 'rounded-[calc(1.5rem-2px)] bg-white p-8 dark:bg-[#161615]'
                        : ''
                "
            >
                <span
                    v-if="plan.highlighted"
                    class="absolute -top-3 left-1/2 inline-flex -translate-x-1/2 items-center gap-1 rounded-full bg-gradient-to-r from-[#f53003] to-[#F8B803] px-3 py-1 text-xs font-semibold text-white shadow-lg"
                >
                    <Sparkles class="h-3 w-3" />
                    Most popular
                </span>
                <div
                    class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br"
                    :class="
                        plan.highlighted
                            ? 'from-[#f53003] to-[#F8B803]'
                            : 'from-[#F8B803] to-[#f5ad00]'
                    "
                >
                    <Sparkles class="h-6 w-6 text-white" />
                </div>
                <h3
                    class="text-2xl font-bold text-[#1b1b18] dark:text-[#EDEDEC]"
                >
                    {{ plan.name }}
                </h3>
                <p class="mt-2 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                    {{ plan.description }}
                </p>
                <p class="mt-6 flex items-baseline gap-1">
                    <span
                        class="text-4xl font-bold text-[#1b1b18] dark:text-[#EDEDEC]"
                        >{{ plan.price_formatted }}</span
                    >
                    <span class="text-sm text-[#706f6c] dark:text-[#A1A09A]"
                        >/ {{ plan.interval }}</span
                    >
                </p>
                <p
                    class="mt-1 text-xs font-medium text-[#f53003] dark:text-[#F8B803]"
                >
                    {{ plan.monthly_credits.toLocaleString() }} credits · about
                    {{ plan.books_estimate }} books
                </p>
                <ul class="mt-6 flex flex-1 flex-col gap-3">
                    <li
                        v-for="feature in plan.features"
                        :key="feature"
                        class="flex items-start gap-3 text-sm text-[#1b1b18] dark:text-[#EDEDEC]"
                    >
                        <Check
                            class="mt-0.5 h-4 w-4 shrink-0 text-[#f53003] dark:text-[#F8B803]"
                        />
                        {{ feature }}
                    </li>
                </ul>

                <Link
                    v-if="mode === 'marketing' && registerHref"
                    :href="registerHref"
                    class="mt-8 inline-flex items-center justify-center rounded-2xl px-6 py-3 font-semibold transition-all hover:scale-[1.02]"
                    :class="
                        plan.highlighted
                            ? 'bg-gradient-to-r from-[#f53003] to-[#F8B803] text-white shadow-lg hover:shadow-xl'
                            : 'border-2 border-[#19140020] text-[#1b1b18] hover:border-[#f53003] hover:text-[#f53003] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#F8B803] dark:hover:text-[#F8B803]'
                    "
                >
                    Start free, upgrade anytime
                </Link>

                <button
                    v-else-if="mode === 'billing'"
                    type="button"
                    class="mt-8 inline-flex cursor-pointer items-center justify-center rounded-2xl px-6 py-3 font-semibold transition-all enabled:hover:scale-[1.02] disabled:cursor-not-allowed disabled:opacity-60"
                    :class="
                        currentPlanKey === plan.key
                            ? 'border-2 border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                            : plan.highlighted
                              ? 'bg-gradient-to-r from-[#f53003] to-[#F8B803] text-white shadow-lg hover:shadow-xl'
                              : 'border-2 border-[#19140020] text-[#1b1b18] hover:border-[#f53003] hover:text-[#f53003] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#F8B803] dark:hover:text-[#F8B803]'
                    "
                    :disabled="
                        currentPlanKey === plan.key ||
                        processingPlanKey !== null
                    "
                    @click="emit('select', plan.key)"
                >
                    {{ planButtonLabel(plan) }}
                </button>
            </div>
        </div>
    </div>
</template>
