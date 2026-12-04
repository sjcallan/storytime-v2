<script setup lang="ts">
import { show as billingShow } from '@/routes/billing';
import type { AppPageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Sparkles } from 'lucide-vue-next';
import { computed } from 'vue';

withDefaults(
    defineProps<{
        variant?: 'pill' | 'row';
    }>(),
    {
        variant: 'pill',
    },
);

const LOW_BALANCE_THRESHOLD = 20;

const page = usePage<AppPageProps>();
const credits = computed(() => page.props.auth.credits);
const isVisible = computed(() => !!credits.value && !credits.value.exempt);
const isLow = computed(
    () => (credits.value?.total ?? 0) < LOW_BALANCE_THRESHOLD,
);
</script>

<template>
    <Link
        v-if="isVisible && credits && variant === 'pill'"
        :href="billingShow()"
        class="group inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-semibold tabular-nums transition-all hover:scale-105 hover:shadow-md"
        :class="
            isLow
                ? 'border-[#f53003]/40 bg-[#f53003]/10 text-[#f53003] dark:border-[#F8B803]/40 dark:bg-[#F8B803]/10 dark:text-[#F8B803]'
                : 'border-border bg-background text-foreground hover:border-[#F8B803]/60'
        "
        :title="
            isLow
                ? 'Running low on credits. Top up in Billing.'
                : 'Your story credits'
        "
    >
        <Sparkles
            class="h-4 w-4 text-[#F8B803] transition-transform group-hover:rotate-12"
        />
        {{ credits.total.toLocaleString() }}
        <span class="sr-only">credits</span>
    </Link>

    <Link
        v-else-if="isVisible && credits"
        :href="billingShow()"
        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors hover:bg-accent"
    >
        <Sparkles class="h-5 w-5 text-[#F8B803]" />
        <span class="flex-1">Billing & Credits</span>
        <span
            class="rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums"
            :class="
                isLow
                    ? 'bg-[#f53003]/10 text-[#f53003] dark:bg-[#F8B803]/10 dark:text-[#F8B803]'
                    : 'bg-muted text-foreground'
            "
        >
            {{ credits.total.toLocaleString() }}
        </span>
    </Link>
</template>
