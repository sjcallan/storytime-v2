<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { formatBillingDate } from '@/lib/billing';
import { show as billingShow } from '@/routes/billing';
import { download } from '@/routes/invoices';
import type { InvoiceItem } from '@/types/billing';
import { Head, Link } from '@inertiajs/vue3';
import { AlertCircle, Download, ExternalLink, Receipt } from 'lucide-vue-next';

defineProps<{
    invoices: InvoiceItem[];
    error?: string | null;
}>();

const statusStyles: Record<string, string> = {
    paid: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    open: 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400',
    void: 'border-border bg-muted text-muted-foreground',
    uncollectible: 'border-destructive/30 bg-destructive/10 text-destructive',
};

function statusLabel(status: string): string {
    return status.charAt(0).toUpperCase() + status.slice(1);
}
</script>

<template>
    <AppLayout>
        <Head title="Invoices" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Invoices"
                    description="Receipts for your Storytime plans and credit packs"
                />

                <Alert v-if="error" variant="destructive">
                    <AlertCircle class="h-4 w-4" />
                    <AlertDescription>{{ error }}</AlertDescription>
                </Alert>

                <div
                    v-if="!error && invoices.length === 0"
                    class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-border bg-card px-6 py-14 text-center"
                >
                    <div
                        class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-[#f53003] to-[#F8B803]"
                    >
                        <Receipt class="h-7 w-7 text-white" />
                    </div>
                    <p class="font-medium text-foreground">No invoices yet</p>
                    <p class="max-w-sm text-sm text-muted-foreground">
                        Invoices appear here after you choose a plan or buy a
                        credit pack.
                    </p>
                    <Link
                        :href="billingShow()"
                        class="mt-2 rounded-xl bg-gradient-to-r from-[#f53003] to-[#F8B803] px-5 py-2 text-sm font-semibold text-white shadow-md transition-all hover:scale-[1.03] hover:shadow-lg"
                    >
                        View plans
                    </Link>
                </div>

                <div
                    v-else-if="invoices.length"
                    class="overflow-hidden rounded-2xl border border-border bg-card shadow-sm"
                >
                    <ul class="divide-y divide-border">
                        <li
                            v-for="invoice in invoices"
                            :key="invoice.id"
                            class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <p
                                        class="truncate text-sm font-medium text-foreground"
                                    >
                                        {{ invoice.description }}
                                    </p>
                                    <Badge
                                        variant="outline"
                                        :class="
                                            statusStyles[invoice.status] ??
                                            statusStyles.void
                                        "
                                    >
                                        {{ statusLabel(invoice.status) }}
                                    </Badge>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ formatBillingDate(invoice.date) }}
                                    <template v-if="invoice.number">
                                        · {{ invoice.number }}</template
                                    >
                                </p>
                            </div>
                            <div class="flex items-center gap-4">
                                <p
                                    class="text-sm font-semibold text-foreground tabular-nums"
                                >
                                    {{ invoice.total }}
                                </p>
                                <a
                                    v-if="invoice.hosted_url"
                                    :href="invoice.hosted_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                                >
                                    <ExternalLink class="h-4 w-4" />
                                    View
                                </a>
                                <a
                                    :href="download.url(invoice.id)"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-[#f53003] transition-colors hover:bg-[#f53003]/10 dark:text-[#F8B803] dark:hover:bg-[#F8B803]/10"
                                >
                                    <Download class="h-4 w-4" />
                                    PDF
                                </a>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
