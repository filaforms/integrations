<?php

declare(strict_types=1);

use FilaForms\Integrations\Integrations\Payments\Stripe\StripePaymentDriver;

return [

    /*
    |--------------------------------------------------------------------------
    | Auto-Discovery
    |--------------------------------------------------------------------------
    |
    | When enabled, integration classes are automatically discovered and
    | registered from the Integrations directory.
    |
    */

    'auto_discover' => env('FILAFORMS_AUTO_DISCOVER', true),

    /*
    |--------------------------------------------------------------------------
    | OAuth Callback URL (Optional)
    |--------------------------------------------------------------------------
    |
    | Override the OAuth callback URL for integrations. Useful for local
    | development with tunneling services (fwd.host, ngrok, etc.).
    |
    | If not set, the default route URL will be used:
    | https://your-site.test/filaforms/connections/oauth/callback
    |
    */

    'oauth_callback_url' => env('FILAFORMS_OAUTH_CALLBACK_URL'),

    /*
    |--------------------------------------------------------------------------
    | Provider Credentials
    |--------------------------------------------------------------------------
    |
    | Credentials grouped by provider. One set of credentials is shared
    | across all integrations for that provider (e.g., Google credentials
    | work for Sheets, Calendar, Drive, etc.).
    |
    */

    'google' => [
        'client_id' => env('FILAFORMS_GOOGLE_CLIENT_ID'),
        'client_secret' => env('FILAFORMS_GOOGLE_CLIENT_SECRET'),
        'api_key' => env('FILAFORMS_GOOGLE_API_KEY'),
    ],

    'stripe' => [
        'secret_key' => env('FILAFORMS_STRIPE_SECRET_KEY'),
        'publishable_key' => env('FILAFORMS_STRIPE_PUBLISHABLE_KEY'),
        'webhook_secret' => env('FILAFORMS_STRIPE_WEBHOOK_SECRET'),
        'fee_percent' => (int) env('FILAFORMS_STRIPE_FEE_PERCENT', 2),
        'currency' => env('FILAFORMS_STRIPE_CURRENCY', 'USD'),
    ],

    'paypal' => [
        'client_id' => env('FILAFORMS_PAYPAL_CLIENT_ID'),
        'client_secret' => env('FILAFORMS_PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('FILAFORMS_PAYPAL_WEBHOOK_ID'),
        'environment' => env('FILAFORMS_PAYPAL_ENVIRONMENT', 'sandbox'),
        'currency' => env('FILAFORMS_PAYPAL_CURRENCY', 'USD'),
    ],

    'salesforce' => [
        'client_id' => env('FILAFORMS_SALESFORCE_CLIENT_ID'),
        'client_secret' => env('FILAFORMS_SALESFORCE_CLIENT_SECRET'),
    ],

    'zapier' => [
        'client_id' => env('FILAFORMS_ZAPIER_CLIENT_ID'),
        'client_secret' => env('FILAFORMS_ZAPIER_CLIENT_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Integration Toggles
    |--------------------------------------------------------------------------
    |
    | Enable or disable individual integrations. Disabled integrations are
    | not registered during auto-discovery — they won't appear in the UI.
    |
    */

    'integrations' => [
        'google_sheets' => ['enabled' => env('FILAFORMS_GOOGLE_SHEETS_ENABLED', false)],
        'notion' => ['enabled' => env('FILAFORMS_NOTION_ENABLED', false)],
        'airtable' => ['enabled' => env('FILAFORMS_AIRTABLE_ENABLED', false)],
        'stripe' => ['enabled' => env('FILAFORMS_STRIPE_ENABLED', false)],
        'paypal' => ['enabled' => env('FILAFORMS_PAYPAL_ENABLED', false)],
        'salesforce' => ['enabled' => env('FILAFORMS_SALESFORCE_ENABLED', false)],
        'hubspot' => ['enabled' => env('FILAFORMS_HUBSPOT_ENABLED', false)],
        'pipedrive' => ['enabled' => env('FILAFORMS_PIPEDRIVE_ENABLED', false)],
        'slack' => ['enabled' => env('FILAFORMS_SLACK_ENABLED', false)],
        'discord' => ['enabled' => env('FILAFORMS_DISCORD_ENABLED', false)],
        'twilio' => ['enabled' => env('FILAFORMS_TWILIO_ENABLED', false)],
        'mailchimp' => ['enabled' => env('FILAFORMS_MAILCHIMP_ENABLED', true)],
        'sendgrid' => ['enabled' => env('FILAFORMS_SENDGRID_ENABLED', false)],
        'aweber' => ['enabled' => env('FILAFORMS_AWEBER_ENABLED', false)],
        'zapier' => ['enabled' => env('FILAFORMS_ZAPIER_ENABLED', true)],
        'webhook' => ['enabled' => env('FILAFORMS_WEBHOOKS_ENABLED', true)],
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Mapping
    |--------------------------------------------------------------------------
    */

    'field_mapping' => [
        'include_unmapped_fields' => false,
        'default_transformation' => 'none',
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment Providers
    |--------------------------------------------------------------------------
    */

    'payments' => [
        'providers' => [
            'stripe' => StripePaymentDriver::class,
        ],
    ],
];
