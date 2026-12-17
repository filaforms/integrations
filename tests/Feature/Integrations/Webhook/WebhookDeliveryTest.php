<?php

declare(strict_types=1);

use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Enums\DeliveryStatus;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Enums\WebhookHttpMethod;
use FilaForms\Integrations\Integrations\Webhook\WebhookIntegration;
use FilaForms\Integrations\Jobs\ProcessIntegrationJob;
use FilaForms\Integrations\Models\FormIntegration;
use FilaForms\Integrations\Models\IntegrationDelivery;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function createWebhookIntegration(array $configOverrides = []): FormIntegration
{
    $defaultConfig = [
        'url' => 'https://example.com/webhook',
        'method' => WebhookHttpMethod::POST->value,
        'sign_requests' => true,
        'secret' => 'whsec_'.base64_encode(str_repeat('a', 32)),
        'headers' => [],
        'selected_fields' => [],
        'selected_metadata' => [],
        'content_type' => 'application/json',
        'verify_ssl' => true,
        'timeout' => 30,
    ];

    return FormIntegration::factory()
        ->forIntegration('webhook')
        ->withConfig(array_merge($defaultConfig, $configOverrides))
        ->create();
}

function createEventData(?string $formId = null): IntegrationEventData
{
    return new IntegrationEventData(
        type: IntegrationEvent::SUBMISSION_CREATED,
        timestamp: now()->toIso8601String(),
        formId: $formId ?? 'form_test123',
        formName: 'Test Contact Form',
        formKey: 'contact-form',
        data: [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'message' => 'Hello world',
        ],
        metadata: [
            'ip' => '203.0.113.42',
            'user_agent' => 'Mozilla/5.0',
            'referrer' => 'https://example.com/contact',
            'submitted_at' => now()->toIso8601String(),
        ],
        submissionId: 'sub_test456',
    );
}

function loadFixture(string $name): array
{
    $path = __DIR__.'/../../../Fixtures/webhook/'.$name;

    return json_decode(file_get_contents($path), true);
}

it('delivers POST to endpoint and records success delivery', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://example.com/webhook'
            && $request->method() === 'POST'
            && $request['data']['submission']['fields']['email'] === 'jane@example.com';
    });

    $delivery = IntegrationDelivery::query()
        ->where('form_integration_id', $integration->id)
        ->first();

    expect($delivery)->not->toBeNull();
    expect($delivery->status)->toBe(DeliveryStatus::SUCCESS);
    expect($delivery->response_status)->toBe(200);
    expect($delivery->attempts)->toBe(1);
});

it('includes Standard Webhooks signature headers', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration([
        'sign_requests' => true,
        'secret' => 'whsec_'.base64_encode(str_repeat('b', 32)),
    ]);
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        return $request->hasHeader('webhook-id')
            && $request->hasHeader('webhook-timestamp')
            && $request->hasHeader('webhook-signature')
            && str_starts_with($request->header('webhook-id')[0], 'msg_')
            && str_starts_with($request->header('webhook-signature')[0], 'v1,');
    });
});

it('delivers without signature headers when signing is disabled', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration([
        'sign_requests' => false,
    ]);
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        return ! $request->hasHeader('webhook-id')
            && ! $request->hasHeader('webhook-timestamp')
            && ! $request->hasHeader('webhook-signature');
    });
});

it('records failed delivery on HTTP 500', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('error-500.json'), 500),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    try {
        ProcessIntegrationJob::dispatchSync($integration, $eventData);
    } catch (Exception) {
        // Job may throw on failure for retry mechanism
    }

    $delivery = IntegrationDelivery::query()
        ->where('form_integration_id', $integration->id)
        ->first();

    expect($delivery)->not->toBeNull();
    expect($delivery->status)->toBeIn([DeliveryStatus::FAILED, DeliveryStatus::RETRYING]);
    expect($delivery->response_status)->toBe(500);
    expect($delivery->error_message)->toContain('HTTP 500');
});

it('records failed delivery on connection timeout', function (): void {
    Http::fake([
        'example.com/webhook' => fn () => throw new ConnectionException('Connection timed out'),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    try {
        ProcessIntegrationJob::dispatchSync($integration, $eventData);
    } catch (Exception) {
        // Job re-throws exceptions for retry
    }

    $delivery = IntegrationDelivery::query()
        ->where('form_integration_id', $integration->id)
        ->first();

    expect($delivery)->not->toBeNull();
    expect($delivery->status)->toBeIn([DeliveryStatus::FAILED, DeliveryStatus::RETRYING]);
    expect($delivery->error_message)->toContain('Connection');
});

it('rejects delivery to private/localhost URLs', function (): void {
    Http::fake();

    $integration = createWebhookIntegration([
        'url' => 'http://127.0.0.1/webhook',
    ]);
    $eventData = createEventData((string) $integration->form_id);

    $handler = app(WebhookIntegration::class);
    $result = $handler->handle($eventData, $integration);

    expect($result->success)->toBeFalse();
    expect($result->errorCode)->toBe('INVALID_URL');

    Http::assertNothingSent();
});

it('refuses delivery to a host that does not resolve or to a private IPv6 literal', function (string $url): void {
    Http::fake();

    $integration = createWebhookIntegration(['url' => $url]);
    $eventData = createEventData((string) $integration->form_id);

    $result = app(WebhookIntegration::class)->handle($eventData, $integration);

    expect($result->success)->toBeFalse();
    expect($result->errorCode)->toBe('INVALID_URL');

    Http::assertNothingSent();
})->with([
    'unresolvable host' => 'https://nonexistent.invalid/webhook',
    'IPv4-mapped IPv6 metadata address' => 'https://[::ffff:169.254.169.254]/latest',
    'IPv6 unspecified address' => 'https://[::]/webhook',
]);

it('does not follow redirects from the webhook url', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response('', 302, ['Location' => 'https://internal.example.com/admin']),
        'internal.example.com/*' => Http::response('secret', 200),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    $result = app(WebhookIntegration::class)->handle($eventData, $integration);

    expect($result->success)->toBeFalse();

    Http::assertSentCount(1);
});

it('returns only a truncated response body in the failure error', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(str_repeat('a', 5000), 500),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    $result = app(WebhookIntegration::class)->handle($eventData, $integration);

    expect(strlen($result->error))->toBeLessThan(1100);
    expect(strlen((string) $result->getResponseBodyAsString()))->toBeLessThan(1100);
});

it('disables integration on 410 Gone response', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response('Gone', 410),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    expect($integration->is_active)->toBeTrue();

    try {
        ProcessIntegrationJob::dispatchSync($integration, $eventData);
    } catch (Exception) {
        // Job fails intentionally on 410
    }

    $integration->refresh();
    expect($integration->is_active)->toBeFalse();
});

it('delivers with custom headers and PUT method', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration([
        'method' => WebhookHttpMethod::PUT->value,
        'headers' => [
            'X-Custom-Header' => 'custom-value',
            'X-Api-Key' => 'my-api-key',
        ],
    ]);
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        return $request->method() === 'PUT'
            && $request->hasHeader('X-Custom-Header', 'custom-value')
            && $request->hasHeader('X-Api-Key', 'my-api-key');
    });
});

it('delivers all fields when selectedFields is empty (backward compat)', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        $body = $request->data();

        return $body['data']['submission']['fields']['name'] === 'Jane Doe'
            && $body['data']['submission']['fields']['email'] === 'jane@example.com'
            && $body['data']['submission']['fields']['message'] === 'Hello world';
    });
});

it('sends only selected fields when selectedFields is configured', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration([
        'selected_fields' => ['name', 'email'],
        'selected_metadata' => [],
    ]);
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        $fields = $request->data()['data']['submission']['fields'];

        return $fields['name'] === 'Jane Doe'
            && $fields['email'] === 'jane@example.com'
            && ! array_key_exists('message', $fields);
    });
});

it('excludes submission id when not in selected_metadata', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration([
        'selected_metadata' => ['_meta_submission_date'],
    ]);
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        $submission = $request->data()['data']['submission'];

        return ! array_key_exists('id', $submission)
            && array_key_exists('submitted_at', $submission)
            && ! array_key_exists('metadata', $request->data()['data']);
    });
});

it('includes both system fields by default (backward compat)', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration([
        'selected_metadata' => [],
    ]);
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        $submission = $request->data()['data']['submission'];

        return array_key_exists('id', $submission)
            && array_key_exists('submitted_at', $submission)
            && ! array_key_exists('metadata', $request->data()['data']);
    });
});

it('payload has no metadata key', function (): void {
    Http::fake([
        'example.com/webhook' => Http::response(loadFixture('success-200.json'), 200),
    ]);

    $integration = createWebhookIntegration();
    $eventData = createEventData((string) $integration->form_id);

    ProcessIntegrationJob::dispatchSync($integration, $eventData);

    Http::assertSent(function (Request $request): bool {
        return ! array_key_exists('metadata', $request->data()['data']);
    });
});
