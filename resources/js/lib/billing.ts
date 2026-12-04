export const INSUFFICIENT_CREDITS_EVENT = 'storytime:insufficient-credits';

export function formatCredits(credits: number): string {
    return `${credits.toLocaleString()} ${Math.abs(credits) === 1 ? 'credit' : 'credits'}`;
}

export function formatBillingDate(isoDate: string | null): string {
    if (!isoDate) {
        return '—';
    }

    return new Date(isoDate).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}
