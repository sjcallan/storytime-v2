<script setup lang="ts">
import BillingConfirmDialog from '@/components/billing/BillingConfirmDialog.vue';
import CreditActivityList from '@/components/billing/CreditActivityList.vue';
import CreditBalanceHero from '@/components/billing/CreditBalanceHero.vue';
import CreditExplainer from '@/components/billing/CreditExplainer.vue';
import CreditPackGrid from '@/components/billing/CreditPackGrid.vue';
import PricingCards from '@/components/billing/PricingCards.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { formatBillingDate } from '@/lib/billing';
import { cancel, portal, resume, subscribe, swap } from '@/routes/billing';
import { purchase as purchasePack } from '@/routes/billing/packs';
import { index as invoicesIndex } from '@/routes/invoices';
import type {
    CreditSummary,
    CreditTransactionItem,
    PricingCatalog,
    PricingPlan,
    SubscriptionSummary,
} from '@/types/billing';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    CreditCard,
    ExternalLink,
    Loader2,
    Receipt,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    credits: CreditSummary;
    subscription: SubscriptionSummary;
    pricing: PricingCatalog;
    transactions: CreditTransactionItem[];
    hasPaymentMethod: boolean;
    status?: string | null;
    error?: string | null;
}>();

const page = usePage();

const statusMessages: Record<string, { title: string; description: string }> = {
    'subscription-started': {
        title: 'Welcome aboard!',
        description:
            'Your plan is active and your monthly credits are ready to use.',
    },
    'credits-added': {
        title: 'Credits added',
        description: 'Your credit pack has been added to your balance.',
    },
    'checkout-processing': {
        title: 'Payment received',
        description:
            'We are finishing up with our payment provider. Your credits will appear within a minute.',
    },
    'plan-changed': {
        title: 'Plan updated',
        description: 'Your plan change has been applied.',
    },
    'subscription-cancelled': {
        title: 'Plan cancelled',
        description:
            'You can keep using your plan credits until the end of this billing period.',
    },
    'subscription-resumed': {
        title: 'Plan resumed',
        description: 'Your plan will renew as normal.',
    },
};

const statusMessage = computed(() =>
    props.status ? statusMessages[props.status] : null,
);
const validationError = computed(() => {
    const errors = page.props.errors as Record<string, string>;

    return errors.plan || errors.pack || null;
});

const hasSubscription = computed(() => props.subscription.status !== 'none');
const currentPlan = computed(
    () =>
        props.pricing.plans.find(
            (plan) => plan.key === props.subscription.plan_key,
        ) ?? null,
);

const processingPlanKey = ref<string | null>(null);
const processingPackKey = ref<string | null>(null);
const processingAction = ref<'cancel' | 'resume' | 'portal' | 'swap' | null>(
    null,
);

const pendingPlan = ref<PricingPlan | null>(null);
const swapDialogOpen = ref(false);
const cancelDialogOpen = ref(false);

const isUpgrade = computed(
    () =>
        !!pendingPlan.value &&
        (!currentPlan.value ||
            pendingPlan.value.price > currentPlan.value.price),
);

const swapDialogDescription = computed(() => {
    if (!pendingPlan.value) {
        return '';
    }

    if (isUpgrade.value) {
        return `You'll be charged the prorated difference today and receive the matching share of ${pendingPlan.value.name}'s ${pendingPlan.value.monthly_credits} monthly credits right away.`;
    }

    return `Your current credits stay put. From your next renewal you'll pay ${pendingPlan.value.price_formatted} and receive ${pendingPlan.value.monthly_credits} credits each month.`;
});

function selectPlan(planKey: string): void {
    const plan = props.pricing.plans.find(
        (candidate) => candidate.key === planKey,
    );

    if (!plan) {
        return;
    }

    if (hasSubscription.value) {
        pendingPlan.value = plan;
        swapDialogOpen.value = true;

        return;
    }

    processingPlanKey.value = plan.key;
    router.post(
        subscribe().url,
        { plan: plan.key },
        { onFinish: () => (processingPlanKey.value = null) },
    );
}

function confirmSwap(): void {
    if (!pendingPlan.value) {
        return;
    }

    processingAction.value = 'swap';
    router.patch(
        swap().url,
        { plan: pendingPlan.value.key },
        {
            preserveScroll: true,
            onFinish: () => {
                processingAction.value = null;
                swapDialogOpen.value = false;
            },
        },
    );
}

function buyPack(packKey: string): void {
    processingPackKey.value = packKey;
    router.post(
        purchasePack().url,
        { pack: packKey },
        { onFinish: () => (processingPackKey.value = null) },
    );
}

function confirmCancel(): void {
    processingAction.value = 'cancel';
    router.post(
        cancel().url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processingAction.value = null;
                cancelDialogOpen.value = false;
            },
        },
    );
}

function resumePlan(): void {
    processingAction.value = 'resume';
    router.post(
        resume().url,
        {},
        {
            preserveScroll: true,
            onFinish: () => (processingAction.value = null),
        },
    );
}

function openPortal(): void {
    processingAction.value = 'portal';
    router.post(
        portal().url,
        {},
        { onFinish: () => (processingAction.value = null) },
    );
}
</script>

<template>
    <AppLayout>
        <Head title="Billing & credits" />

        <SettingsLayout>
            <div class="space-y-10">
                <div class="space-y-6">
                    <HeadingSmall
                        title="Billing & Credits"
                        description="Your story credits, plan, and payment details in one place"
                    />

                    <Alert
                        v-if="statusMessage"
                        class="border-emerald-500/30 bg-emerald-500/5 text-emerald-800 dark:text-emerald-300"
                    >
                        <CheckCircle2 class="h-4 w-4" />
                        <AlertTitle>{{ statusMessage.title }}</AlertTitle>
                        <AlertDescription>{{
                            statusMessage.description
                        }}</AlertDescription>
                    </Alert>

                    <Alert
                        v-if="error || validationError"
                        variant="destructive"
                    >
                        <AlertCircle class="h-4 w-4" />
                        <AlertTitle>Something needs your attention</AlertTitle>
                        <AlertDescription>{{
                            error || validationError
                        }}</AlertDescription>
                    </Alert>

                    <CreditBalanceHero
                        :credits="credits"
                        :subscription="subscription"
                    />
                </div>

                <!-- Current plan -->
                <section v-if="hasSubscription" class="space-y-4">
                    <h3 class="text-base font-semibold text-foreground">
                        Your plan
                    </h3>
                    <div
                        class="flex flex-col gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <p
                                    class="text-lg font-semibold text-foreground"
                                >
                                    {{
                                        subscription.plan_name ??
                                        'Storytime plan'
                                    }}
                                </p>
                                <Badge
                                    v-if="subscription.status === 'active'"
                                    class="border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400"
                                    variant="outline"
                                >
                                    Active
                                </Badge>
                                <Badge
                                    v-else-if="
                                        subscription.status === 'cancelling'
                                    "
                                    variant="secondary"
                                >
                                    Ends
                                    {{
                                        formatBillingDate(subscription.ends_at)
                                    }}
                                </Badge>
                                <Badge
                                    v-else-if="
                                        subscription.status === 'past_due'
                                    "
                                    variant="destructive"
                                >
                                    Payment overdue
                                </Badge>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                <template v-if="subscription.price_formatted">
                                    {{ subscription.price_formatted }} / month ·
                                    {{
                                        subscription.monthly_credits?.toLocaleString()
                                    }}
                                    credits
                                </template>
                                <template v-if="subscription.renews_at">
                                    · Renews
                                    {{
                                        formatBillingDate(
                                            subscription.renews_at,
                                        )
                                    }}
                                </template>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="subscription.status === 'cancelling'"
                                class="bg-gradient-to-r from-[#f53003] to-[#F8B803] text-white hover:opacity-90"
                                :disabled="processingAction !== null"
                                @click="resumePlan"
                            >
                                <Loader2
                                    v-if="processingAction === 'resume'"
                                    class="animate-spin"
                                />
                                Resume plan
                            </Button>
                            <Button
                                v-else
                                variant="outline"
                                :disabled="processingAction !== null"
                                @click="cancelDialogOpen = true"
                            >
                                Cancel plan
                            </Button>
                        </div>
                    </div>
                </section>

                <!-- Plans -->
                <section class="space-y-4">
                    <div>
                        <h3 class="text-base font-semibold text-foreground">
                            {{
                                hasSubscription
                                    ? 'Change plan'
                                    : 'Choose a monthly plan'
                            }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            Plan credits refresh every month. Cancel anytime.
                        </p>
                    </div>
                    <PricingCards
                        :pricing="pricing"
                        mode="billing"
                        :current-plan-key="
                            subscription.status === 'cancelling'
                                ? null
                                : subscription.plan_key
                        "
                        :processing-plan-key="processingPlanKey"
                        @select="selectPlan"
                    />
                </section>

                <!-- Credit packs -->
                <section class="space-y-4">
                    <div>
                        <h3 class="text-base font-semibold text-foreground">
                            Top up with a credit pack
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            One-time purchase. Pack credits never expire and are
                            used after your plan credits.
                        </p>
                    </div>
                    <CreditPackGrid
                        :packs="pricing.packs"
                        :processing-pack-key="processingPackKey"
                        @purchase="buyPack"
                    />
                </section>

                <CreditExplainer :pricing="pricing" :show-packs="false" />

                <!-- Payment & invoices -->
                <section class="space-y-4">
                    <h3 class="text-base font-semibold text-foreground">
                        Payment details
                    </h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <button
                            type="button"
                            class="group flex cursor-pointer items-center gap-4 rounded-2xl border border-border bg-card p-5 text-left shadow-sm transition-all hover:border-[#F8B803]/60 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="processingAction !== null"
                            @click="openPortal"
                        >
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-muted"
                            >
                                <Loader2
                                    v-if="processingAction === 'portal'"
                                    class="h-5 w-5 animate-spin"
                                />
                                <CreditCard
                                    v-else
                                    class="h-5 w-5 text-foreground"
                                />
                            </div>
                            <div class="flex-1">
                                <p class="font-medium text-foreground">
                                    Payment methods
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    {{
                                        hasPaymentMethod
                                            ? 'Update your card or billing address'
                                            : 'Add a card or billing address'
                                    }}
                                </p>
                            </div>
                            <ExternalLink
                                class="h-4 w-4 text-muted-foreground transition-transform group-hover:translate-x-0.5"
                            />
                        </button>
                        <Link
                            :href="invoicesIndex()"
                            class="group flex items-center gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm transition-all hover:border-[#F8B803]/60 hover:shadow-md"
                        >
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-muted"
                            >
                                <Receipt class="h-5 w-5 text-foreground" />
                            </div>
                            <div class="flex-1">
                                <p class="font-medium text-foreground">
                                    Invoices
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    Download receipts for plans and packs
                                </p>
                            </div>
                        </Link>
                    </div>
                </section>

                <!-- Activity -->
                <section class="space-y-4">
                    <h3 class="text-base font-semibold text-foreground">
                        Recent credit activity
                    </h3>
                    <CreditActivityList :transactions="transactions" />
                </section>
            </div>

            <BillingConfirmDialog
                v-model:open="swapDialogOpen"
                :title="
                    pendingPlan
                        ? `Switch to ${pendingPlan.name}?`
                        : 'Switch plan?'
                "
                :description="swapDialogDescription"
                :confirm-label="isUpgrade ? 'Upgrade now' : 'Switch plan'"
                :processing="processingAction === 'swap'"
                @confirm="confirmSwap"
            />

            <BillingConfirmDialog
                v-model:open="cancelDialogOpen"
                title="Cancel your plan?"
                :description="`Your plan stays active until ${subscription.renews_at ? formatBillingDate(subscription.renews_at) : 'the end of this billing period'}, and you can keep using its credits until then. Pack credits are always yours to keep.`"
                confirm-label="Cancel plan"
                cancel-label="Keep my plan"
                destructive
                :processing="processingAction === 'cancel'"
                @confirm="confirmCancel"
            />
        </SettingsLayout>
    </AppLayout>
</template>
