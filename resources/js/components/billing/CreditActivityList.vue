<script setup lang="ts">
import { formatBillingDate } from '@/lib/billing';
import type { CreditTransactionItem } from '@/types/billing';
import { ArrowDownRight, ArrowUpRight, History } from 'lucide-vue-next';

defineProps<{
    transactions: CreditTransactionItem[];
}>();
</script>

<template>
    <div class="rounded-2xl border border-border bg-card shadow-sm">
        <div
            v-if="transactions.length === 0"
            class="flex flex-col items-center gap-2 px-6 py-12 text-center text-muted-foreground"
        >
            <History class="h-8 w-8" />
            <p class="text-sm">
                Credit activity will appear here once you start creating.
            </p>
        </div>

        <ul v-else class="divide-y divide-border">
            <li
                v-for="transaction in transactions"
                :key="transaction.id"
                class="flex items-center gap-4 px-5 py-3.5"
            >
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                    :class="
                        transaction.amount >= 0
                            ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                            : 'bg-[#f53003]/10 text-[#f53003] dark:bg-[#F8B803]/10 dark:text-[#F8B803]'
                    "
                >
                    <ArrowUpRight
                        v-if="transaction.amount >= 0"
                        class="h-4 w-4"
                    />
                    <ArrowDownRight v-else class="h-4 w-4" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-foreground">
                        {{ transaction.description || transaction.type_label }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ transaction.type_label }} ·
                        {{ formatBillingDate(transaction.created_at) }}
                    </p>
                </div>
                <div class="text-right">
                    <p
                        class="text-sm font-semibold tabular-nums"
                        :class="
                            transaction.amount >= 0
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-foreground'
                        "
                    >
                        {{ transaction.amount >= 0 ? '+' : ''
                        }}{{ transaction.amount.toLocaleString() }}
                    </p>
                    <p class="text-xs text-muted-foreground tabular-nums">
                        {{ transaction.balance_after.toLocaleString() }} left
                    </p>
                </div>
            </li>
        </ul>
    </div>
</template>
