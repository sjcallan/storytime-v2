<script setup lang="ts">
import type { CreditPack } from '@/types/billing';
import { Loader2, Package } from 'lucide-vue-next';

defineProps<{
    packs: CreditPack[];
    processingPackKey?: string | null;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    purchase: [packKey: string];
}>();
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <div
            v-for="pack in packs"
            :key="pack.key"
            class="flex items-center gap-4 rounded-2xl border border-border bg-card p-5 shadow-sm transition-all hover:border-[#F8B803]/60 hover:shadow-md"
        >
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#F8B803] to-[#f5ad00]"
            >
                <Package class="h-6 w-6 text-white" />
            </div>
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-foreground">{{ pack.name }}</p>
                <p class="text-sm text-muted-foreground">
                    {{ pack.credits.toLocaleString() }} credits · about
                    {{ pack.books_estimate }}
                    {{ pack.books_estimate === 1 ? 'book' : 'books' }}
                </p>
            </div>
            <button
                type="button"
                class="inline-flex min-w-24 cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#f53003] to-[#F8B803] px-4 py-2 text-sm font-semibold text-white shadow-md transition-all enabled:hover:scale-[1.03] enabled:hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="disabled || !!processingPackKey"
                @click="emit('purchase', pack.key)"
            >
                <Loader2
                    v-if="processingPackKey === pack.key"
                    class="h-4 w-4 animate-spin"
                />
                <template v-else>{{ pack.price_formatted }}</template>
            </button>
        </div>
    </div>
</template>
