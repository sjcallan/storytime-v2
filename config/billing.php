<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Billing Toggle
    |--------------------------------------------------------------------------
    |
    | When disabled, the credit gate allows every action and usage is not
    | metered. Useful for local development without Stripe.
    |
    */

    'enabled' => (bool) env('BILLING_ENABLED', true),

    /*
    | Admins bypass the credit gate and are never charged.
    */

    'exempt_admins' => (bool) env('BILLING_EXEMPT_ADMINS', true),

    /*
    |--------------------------------------------------------------------------
    | Free Trial
    |--------------------------------------------------------------------------
    |
    | A one-time grant of credits given at signup. Enough for roughly one
    | illustrated storybook. No card is required.
    |
    */

    'trial_credits' => (int) env('BILLING_TRIAL_CREDITS', 60),

    /*
    | Credits a typical illustrated storybook consumes (cover, three
    | character portraits and two illustrated chapters). Used for the
    | "about N books" estimates shown to users.
    */

    'credits_per_book' => 55,

    /*
    |--------------------------------------------------------------------------
    | Action Costs (credits)
    |--------------------------------------------------------------------------
    |
    | What each metered action spends when it completes successfully.
    | Worst-case provider cost is roughly $0.008 per credit, so every plan
    | and pack below sells credits at a healthy margin.
    |
    */

    'costs' => [
        'chapter_text' => 2,
        'image' => 5,
        'chat_message' => 1,
        'transcription' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Entry Estimates (credits)
    |--------------------------------------------------------------------------
    |
    | The minimum balance required before a user-initiated request may start.
    | Each estimate covers the full cascade the request triggers, so a
    | balance can only overrun by a small, bounded amount.
    |
    */

    'estimates' => [
        'book_creation' => 37,
        'chapter_generation' => 17,
        'chapter_edit' => 12,
        'image_generation' => 5,
        'chat_message' => 1,
        'transcription' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscription Plans
    |--------------------------------------------------------------------------
    |
    | Monthly plans grant an allowance each paid invoice. Unused allowance
    | expires at renewal. Prices are in cents and are synced to Stripe with
    | `php artisan billing:sync-stripe-catalog`.
    |
    */

    'subscription_type' => 'default',

    'plans' => [
        'storyteller' => [
            'name' => 'Storyteller',
            'description' => 'For families who read together every week.',
            'price' => 799,
            'interval' => 'month',
            'monthly_credits' => 400,
            'lookup_key' => 'storytime_storyteller_monthly',
            'features' => [
                '400 story credits every month',
                'About 7 illustrated storybooks',
                'Unlimited profiles',
                'Chat with every character',
            ],
            'highlighted' => false,
        ],
        'family' => [
            'name' => 'Family',
            'description' => 'For busy imaginations and multiple young authors.',
            'price' => 1499,
            'interval' => 'month',
            'monthly_credits' => 900,
            'lookup_key' => 'storytime_family_monthly',
            'features' => [
                '900 story credits every month',
                'About 16 illustrated storybooks',
                'Unlimited profiles',
                'Chat with every character',
                'Best value per credit',
            ],
            'highlighted' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Credit Packs
    |--------------------------------------------------------------------------
    |
    | One-time purchases. Pack credits never expire and are spent after the
    | monthly allowance.
    |
    */

    'packs' => [
        'small' => [
            'name' => 'Story Pack',
            'price' => 599,
            'credits' => 250,
            'lookup_key' => 'storytime_pack_250',
        ],
        'large' => [
            'name' => 'Library Pack',
            'price' => 1199,
            'credits' => 600,
            'lookup_key' => 'storytime_pack_600',
        ],
    ],

];
