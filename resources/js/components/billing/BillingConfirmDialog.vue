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
import { Loader2 } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        title: string;
        description: string;
        confirmLabel: string;
        cancelLabel?: string;
        destructive?: boolean;
        processing?: boolean;
    }>(),
    {
        cancelLabel: 'Never mind',
        destructive: false,
        processing: false,
    },
);

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
    confirm: [];
}>();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription>{{ description }}</DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    :disabled="processing"
                    @click="open = false"
                >
                    {{ cancelLabel }}
                </Button>
                <Button
                    :variant="destructive ? 'destructive' : 'default'"
                    :class="
                        destructive
                            ? ''
                            : 'bg-gradient-to-r from-[#f53003] to-[#F8B803] text-white hover:opacity-90'
                    "
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    <Loader2 v-if="processing" class="animate-spin" />
                    {{ confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
