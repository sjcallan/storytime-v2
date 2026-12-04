<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useInsufficientCredits } from '@/composables/useInsufficientCredits';
import { formatCredits } from '@/lib/billing';
import { show as billingShow } from '@/routes/billing';
import { Link } from '@inertiajs/vue3';
import { Sparkles } from 'lucide-vue-next';

const { isOpen, detail } = useInsufficientCredits();
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent class="overflow-hidden p-0 sm:max-w-md">
            <div
                class="bg-gradient-to-br from-[#f53003] via-[#F8B803] to-[#F0ACB8] px-6 pt-8 pb-6 text-center text-white"
            >
                <div
                    class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white/20 backdrop-blur-sm"
                >
                    <Sparkles class="h-7 w-7" />
                </div>
                <DialogHeader
                    class="mt-4 items-center text-center sm:text-center"
                >
                    <DialogTitle class="text-xl text-white"
                        >You need a few more credits</DialogTitle
                    >
                    <DialogDescription class="text-white/90">
                        {{
                            detail?.message ??
                            'Top up your credits to keep the story going.'
                        }}
                    </DialogDescription>
                </DialogHeader>
            </div>

            <div v-if="detail" class="grid grid-cols-2 gap-3 px-6 pt-5">
                <div class="rounded-xl bg-muted p-3 text-center">
                    <p class="text-xs text-muted-foreground">
                        This needs about
                    </p>
                    <p class="text-lg font-semibold text-foreground">
                        {{ formatCredits(detail.required_credits) }}
                    </p>
                </div>
                <div class="rounded-xl bg-muted p-3 text-center">
                    <p class="text-xs text-muted-foreground">You have</p>
                    <p class="text-lg font-semibold text-foreground">
                        {{ formatCredits(detail.available_credits) }}
                    </p>
                </div>
            </div>

            <DialogFooter class="gap-2 px-6 pt-5 pb-6">
                <Button variant="outline" @click="isOpen = false"
                    >Not now</Button
                >
                <Button
                    as-child
                    class="bg-gradient-to-r from-[#f53003] to-[#F8B803] text-white hover:opacity-90"
                >
                    <Link :href="billingShow()" @click="isOpen = false"
                        >See plans & packs</Link
                    >
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
