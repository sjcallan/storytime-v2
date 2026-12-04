import { INSUFFICIENT_CREDITS_EVENT } from '@/lib/billing';
import type { InsufficientCreditsDetail } from '@/types/billing';
import axios from 'axios';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const PAYMENT_REQUIRED = 402;

/**
 * Broadcast a window event when an API response says the user is out of credits.
 */
export function notifyIfInsufficientCredits(
    status: number,
    payload: unknown,
): boolean {
    const detail = payload as Partial<InsufficientCreditsDetail> & {
        code?: string;
    };

    if (
        status !== PAYMENT_REQUIRED ||
        detail?.code !== 'insufficient_credits'
    ) {
        return false;
    }

    window.dispatchEvent(
        new CustomEvent<InsufficientCreditsDetail>(INSUFFICIENT_CREDITS_EVENT, {
            detail: detail as InsufficientCreditsDetail,
        }),
    );

    return true;
}

let axiosInterceptorRegistered = false;

/**
 * Route axios 402 responses through the same out-of-credits event as apiFetch.
 */
export function registerInsufficientCreditsInterceptor(): void {
    if (axiosInterceptorRegistered) {
        return;
    }

    axiosInterceptorRegistered = true;

    axios.interceptors.response.use(undefined, (error) => {
        if (error?.response) {
            notifyIfInsufficientCredits(
                error.response.status,
                error.response.data,
            );
        }

        return Promise.reject(error);
    });
}

/**
 * Listen for out-of-credits events, exposing the latest one for a dialog.
 */
export function useInsufficientCredits() {
    const isOpen = ref(false);
    const detail = ref<InsufficientCreditsDetail | null>(null);

    const handleEvent = (event: Event) => {
        detail.value = (event as CustomEvent<InsufficientCreditsDetail>).detail;
        isOpen.value = true;
    };

    onMounted(() =>
        window.addEventListener(INSUFFICIENT_CREDITS_EVENT, handleEvent),
    );
    onBeforeUnmount(() =>
        window.removeEventListener(INSUFFICIENT_CREDITS_EVENT, handleEvent),
    );

    return { isOpen, detail };
}
