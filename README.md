# FilaForms Integrations

[![Tests](https://github.com/filaforms/integrations/actions/workflows/tests.yml/badge.svg)](https://github.com/filaforms/integrations/actions/workflows/tests.yml)
[![PHPStan](https://github.com/filaforms/integrations/actions/workflows/phpstan.yml/badge.svg)](https://github.com/filaforms/integrations/actions/workflows/phpstan.yml)

**Scalable integration architecture for FilaForms** - Supporting 85+ integrations with minimal code duplication.

This package provides the foundation for connecting FilaForms to external services like payment processors, CRM systems, email marketing platforms, and more. It features a powerful field mapping system (like JotForm's "Question Mapper") and generic base classes that enable adding new integrations with minimal code.

## Key Features

- **Field Mapping System**: Map form fields to integration-specific fields with transformations
- **OAuth Token Management**: Automatic token storage, refresh, and lifecycle management
- **Generic Base Classes**: Add new integrations in 10-50 lines of code
- **Auto-Discovery**: Automatically finds and registers integration classes
- **4 Core Interface Types**: Payment, API Write, Tracking, and Field Mapping
- **Full Alpha Development**: No backward compatibility constraints - implementing the best possible solutions

## Architecture Overview

The package is built on a 4-interface system that covers 85+ integrations:

### Core Interfaces

1. **IntegrationInterface** (Base) - All integrations implement this
2. **PaymentProviderInterface** - Payment processors (Stripe, PayPal, Paddle, etc.)
3. **ApiWriteIntegrationInterface** - CRM, storage, email marketing (with field mapping)
4. **TrackingIntegrationInterface** - Analytics platforms (Google Analytics, Meta Pixel)

### Generic Base Classes

- `GenericApiIntegration` - Base for 40+ API integrations
- `GenericOAuthIntegration` - Base for 28+ OAuth integrations
- `GenericCrmIntegration` - Base for CRM systems
- `GenericEmailMarketingIntegration` - Base for email marketing

## Installation

Add the package to your project:

```bash
composer require filaforms/integrations
```

Run migrations:

```bash
php artisan migrate
```

Publish config (optional):

```bash
php artisan vendor:publish --tag="filaforms-integrations-config"
```

## Field Mapping System

The field mapping system is the critical component that enables scaling to 150+ integrations without custom code per integration.

### How It Works

Users configure field mappings in the UI:
- Map form fields to integration-specific fields
- Apply transformations (uppercase, lowercase, date formatting, etc.)
- Add static values (e.g., `source: "web_form"`)

### Example Field Mapping Configuration

```php
$mapping = new FieldMappingData(
    fieldMappings: [
        'email' => 'email_address',
        'full_name' => 'name',
        'created_at' => 'signup_date',
    ],
    transformations: [
        'email' => 'lowercase',
        'created_at' => 'date_iso',
    ],
    staticValues: [
        'source' => 'web_form',
        'status' => 'active',
    ]
);
```

### Available Transformations

- `uppercase` - Convert to UPPERCASE
- `lowercase` - Convert to lowercase
- `trim` - Remove whitespace
- `date_iso` - ISO 8601 date format
- `date_us` - US date format (MM/DD/YYYY)
- `boolean` - Cast to true/false
- `number` - Cast to number
- `integer` - Cast to integer
- `json` - Convert to JSON
- `comma_separated` - Array to CSV
- `first_item` - First array element
- `last_item` - Last array element
- `count` - Count array items or string length

## Creating a New Integration

Adding a new integration is simple thanks to the generic base classes. The base class handles:
- Field mapping
- API requests with proper error handling
- OAuth token management (if using GenericOAuthIntegration)
- Connection testing
- Config schema generation

See `GoogleSheetsIntegration` for a complete OAuth + field mapping example, or `WebhookIntegration` for a simpler implementation.

## OAuth Token Management

The package automatically manages OAuth tokens for integrations that require OAuth authentication.

### Features

- Encrypted token storage
- Automatic token refresh before expiration
- Token lifecycle tracking
- Multiple tokens per form (different integrations)

### Usage

```php
// Store OAuth token after authorization
$tokenManager->store($integration, [
    'access_token' => 'token_here',
    'refresh_token' => 'refresh_token_here',
    'expires_in' => 3600,
]);

// Get valid token (auto-refreshes if needed)
$token = $tokenManager->getValidToken($integration);

// Check if token is valid
if ($tokenManager->hasValidToken($integration)) {
    // Use integration
}
```

## Integration Categories

Integrations are organized into categories:

- **Payments** - Stripe Connect (OAuth + platform payments + webhooks)
- **Storage** - Google Sheets (OAuth + field mapping reference implementation)
- **Communication** - Webhooks
- **Automation** - Zapier, webhook-based integrations

The architecture supports 85+ integrations through generic base classes. Current implementations serve as reference patterns for adding new integrations in each category.

## Configuration

The package is configured via `config/filaforms-integrations.php`:

```php
return [
    // Auto-discover integrations
    'auto_discover' => true,

    // Field mapping defaults
    'field_mapping' => [
        'include_unmapped_fields' => false,
        'default_transformation' => 'none',
    ],

    // Integration-specific configuration
    'stripe' => [
        'enabled' => env('FILAFORMS_STRIPE_ENABLED', false),
        'secret_key' => env('FILAFORMS_STRIPE_SECRET_KEY'),
        'publishable_key' => env('FILAFORMS_STRIPE_PUBLISHABLE_KEY'),
        'client_id' => env('FILAFORMS_STRIPE_CLIENT_ID'),
        'webhook_secret' => env('FILAFORMS_STRIPE_WEBHOOK_SECRET'),
        'fee_percent' => (int) env('FILAFORMS_STRIPE_FEE_PERCENT', 2),
        'currency' => env('FILAFORMS_STRIPE_CURRENCY', 'USD'),
    ],
];
```

## Testing

Run tests:

```bash
composer test
```

Run code style fixer:

```bash
composer format
```

Run static analysis:

```bash
composer analyse
```

## Roadmap

### Phase 1: Foundation (Complete)
- ✅ 4 core interfaces
- ✅ Field mapping system
- ✅ OAuth token manager
- ✅ Generic base classes
- ✅ Auto-discovery

### Phase 2: Reference Integrations (Complete)
- ✅ Google Sheets (OAuth + field mapping)
- ✅ Stripe (payment processing with webhooks)
- ✅ Webhooks (generic webhook integration)
- ✅ Zapier (automation platform)

### Phase 3: Expand (Ongoing)
- [ ] Add 10-20 high-demand integrations
- [ ] Payment provider abstraction
- [ ] Tracking script injection
- [ ] Integration marketplace

## Architecture Benefits

### For Developers
- **DRY**: Generic base classes eliminate code duplication
- **Type-Safe**: Full PHP 8.4+ type hints and Spatie Data DTOs
- **Testable**: Each integration is independently testable
- **Documented**: Clear interfaces and comprehensive docs

### For Users
- **Scalable**: Add integrations without core changes
- **Flexible**: Field mapping adapts to any integration
- **Reliable**: OAuth token management prevents failures
- **Fast**: Auto-discovery finds new integrations automatically

## License

MIT License. See [LICENSE.md](LICENSE.md) for details.

## Credits

- [Manuk Minasyan](https://github.com/manukminasyan)
- Powered by [FilaForms](https://github.com/filaforms)
- Built with [Filament](https://filamentphp.com)
