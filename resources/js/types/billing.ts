export interface PricingPlan {
    key: string;
    name: string;
    description: string;
    price: number;
    price_formatted: string;
    interval: string;
    monthly_credits: number;
    books_estimate: number;
    features: string[];
    highlighted: boolean;
}

export interface CreditPack {
    key: string;
    name: string;
    price: number;
    price_formatted: string;
    credits: number;
    books_estimate: number;
}

export interface PricingCatalog {
    trial_credits: number;
    credits_per_book: number;
    costs: {
        chapter_text: number;
        image: number;
        chat_message: number;
        transcription: number;
    };
    plans: PricingPlan[];
    packs: CreditPack[];
}

export type BillableAction =
    | 'book_creation'
    | 'chapter_generation'
    | 'chapter_edit'
    | 'image_generation'
    | 'chat_message'
    | 'transcription';

export type SubscriptionStatus = 'none' | 'active' | 'cancelling' | 'past_due';

export interface CreditSummary {
    total: number;
    plan: number;
    purchased: number;
    books_remaining: number;
    plan_key: string | null;
    plan_name: string | null;
    status: SubscriptionStatus;
    exempt: boolean;
}

export interface SubscriptionSummary {
    plan_key: string | null;
    plan_name: string | null;
    price_formatted: string | null;
    monthly_credits: number | null;
    status: SubscriptionStatus;
    renews_at: string | null;
    ends_at: string | null;
}

export interface CreditTransactionItem {
    id: string;
    type: string;
    type_label: string;
    description: string | null;
    amount: number;
    balance_after: number;
    created_at: string | null;
}

export interface InvoiceItem {
    id: string;
    number: string | null;
    date: string;
    total: string;
    status: string;
    description: string;
    hosted_url: string | null;
}

export interface InsufficientCreditsDetail {
    message: string;
    action: string;
    required_credits: number;
    available_credits: number;
    billing_url: string;
}
