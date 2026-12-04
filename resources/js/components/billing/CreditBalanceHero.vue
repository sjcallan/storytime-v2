<script setup lang="ts">
import { formatBillingDate } from '@/lib/billing';
import type { CreditSummary, SubscriptionSummary } from '@/types/billing';
import {
    BookOpen,
    Infinity as InfinityIcon,
    Package,
    RefreshCw,
    Sparkles,
} from 'lucide-vue-next';

defineProps<{
    credits: CreditSummary;
    subscription: SubscriptionSummary;
}>();
</script>

<template>
    <div
        class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#f53003] via-[#F8B803] to-[#F0ACB8] p-6 text-white shadow-xl sm:p-8"
    >
        <div
            class="relative z-10 flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <p
                    class="flex items-center gap-2 text-sm font-medium text-white/80"
                >
                    <Sparkles class="h-4 w-4" />
                    Available credits
                </p>
                <p class="mt-2 text-5xl font-bold tracking-tight">
                    <template v-if="credits.exempt">
                        <InfinityIcon class="inline h-12 w-12" />
                    </template>
                    <template v-else>{{
                        credits.total.toLocaleString()
                    }}</template>
                </p>
                <p class="mt-2 flex items-center gap-2 text-sm text-white/90">
                    <BookOpen class="h-4 w-4" />
                    <template v-if="credits.exempt"
                        >Billing is not applied to your account</template
                    >
                    <template v-else-if="credits.books_remaining > 0">
                        About {{ credits.books_remaining }} illustrated
                        {{
                            credits.books_remaining === 1
                                ? 'storybook'
                                : 'storybooks'
                        }}
                        left
                    </template>
                    <template v-else
                        >Enough for chapters and chats. Top up for a full new
                        book.</template
                    >
                </p>
            </div>

            <div
                v-if="!credits.exempt"
                class="grid grid-cols-2 gap-3 sm:min-w-72"
            >
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur-sm">
                    <p
                        class="flex items-center gap-1.5 text-xs font-medium text-white/80"
                    >
                        <RefreshCw class="h-3.5 w-3.5" />
                        Plan credits
                    </p>
                    <p class="mt-1 text-xl font-semibold">
                        {{ credits.plan.toLocaleString() }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-white/75">
                        <template v-if="subscription.renews_at"
                            >Refresh
                            {{
                                formatBillingDate(subscription.renews_at)
                            }}</template
                        >
                        <template v-else-if="subscription.ends_at"
                            >Until
                            {{
                                formatBillingDate(subscription.ends_at)
                            }}</template
                        >
                        <template v-else>Includes trial credits</template>
                    </p>
                </div>
                <div class="rounded-2xl bg-white/15 p-4 backdrop-blur-sm">
                    <p
                        class="flex items-center gap-1.5 text-xs font-medium text-white/80"
                    >
                        <Package class="h-3.5 w-3.5" />
                        Pack credits
                    </p>
                    <p class="mt-1 text-xl font-semibold">
                        {{ credits.purchased.toLocaleString() }}
                    </p>
                    <p class="mt-0.5 text-[11px] text-white/75">Never expire</p>
                </div>
            </div>
        </div>

        <p
            v-if="!credits.exempt && credits.total === 0"
            class="relative z-10 mt-4 text-sm font-medium"
        >
            You're out of credits. Choose a plan or add a pack below to keep
            creating.
        </p>

        <div
            class="absolute -top-20 -right-20 h-64 w-64 rounded-full bg-white/10 blur-3xl"
        ></div>
        <div
            class="absolute -bottom-20 -left-20 h-64 w-64 rounded-full bg-white/10 blur-3xl"
        ></div>
    </div>
</template>
