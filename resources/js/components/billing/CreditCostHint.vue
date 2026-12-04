<script setup lang="ts">
import type { AppPageProps } from '@/types';
import type { BillableAction } from '@/types/billing';
import { usePage } from '@inertiajs/vue3';
import { Sparkles } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    action: BillableAction;
}>();

const page = usePage<AppPageProps>();

const estimate = computed(
    () => page.props.config?.billing?.estimates?.[props.action] ?? null,
);
const isVisible = computed(
    () =>
        estimate.value !== null &&
        !!page.props.auth.credits &&
        !page.props.auth.credits.exempt,
);
</script>

<template>
    <span
        v-if="isVisible"
        class="inline-flex items-center gap-1 rounded-full bg-black/10 px-2 py-0.5 text-[11px] font-medium tabular-nums opacity-90 dark:bg-white/15"
        :title="`Uses about ${estimate} credits`"
    >
        <Sparkles class="h-3 w-3" />
        ~{{ estimate }}
    </span>
</template>
