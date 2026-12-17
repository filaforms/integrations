<?php

declare(strict_types=1);

use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Enums\IntegrationEvent;

it('builds webhook payload without metadata key', function (): void {
    $event = new IntegrationEventData(
        type: IntegrationEvent::SUBMISSION_CREATED,
        timestamp: '2026-03-07T14:30:00+00:00',
        formId: 'form_123',
        formName: 'Contact Form',
        formKey: 'contact-form',
        data: ['name' => 'John', 'email' => 'john@example.com'],
        metadata: ['ip' => '127.0.0.1', 'user_agent' => 'Mozilla/5.0'],
        submissionId: 'sub_456',
    );

    $payload = $event->toWebhookPayload();

    expect($payload['data'])->not->toHaveKey('metadata');
    expect($payload['data']['submission']['id'])->toBe('sub_456');
    expect($payload['data']['submission'])->toHaveKey('submitted_at');
    expect($payload['data']['submission']['fields'])->toBe(['name' => 'John', 'email' => 'john@example.com']);
});

it('conditionally includes submission id and submitted_at', function (): void {
    $event = new IntegrationEventData(
        type: IntegrationEvent::SUBMISSION_CREATED,
        timestamp: '2026-03-07T14:30:00+00:00',
        formId: 'form_123',
        formName: 'Contact Form',
        data: ['name' => 'John'],
        metadata: ['submitted_at' => '2026-03-07T14:30:00+00:00'],
        submissionId: 'sub_456',
    );

    $withBoth = $event->toWebhookPayload(includeSubmissionId: true, includeSubmittedAt: true);
    expect($withBoth['data']['submission'])->toHaveKey('id');
    expect($withBoth['data']['submission'])->toHaveKey('submitted_at');

    $withoutId = $event->toWebhookPayload(includeSubmissionId: false, includeSubmittedAt: true);
    expect($withoutId['data']['submission'])->not->toHaveKey('id');
    expect($withoutId['data']['submission'])->toHaveKey('submitted_at');

    $withoutDate = $event->toWebhookPayload(includeSubmissionId: true, includeSubmittedAt: false);
    expect($withoutDate['data']['submission'])->toHaveKey('id');
    expect($withoutDate['data']['submission'])->not->toHaveKey('submitted_at');
});

it('uses timestamp as fallback when submitted_at not in metadata', function (): void {
    $event = new IntegrationEventData(
        type: IntegrationEvent::SUBMISSION_CREATED,
        timestamp: '2026-03-07T14:30:00+00:00',
        formId: 'form_123',
        formName: 'Contact Form',
        data: ['name' => 'John'],
        submissionId: 'sub_456',
    );

    $payload = $event->toWebhookPayload(includeSubmittedAt: true);

    expect($payload['data']['submission']['submitted_at'])->toBe('2026-03-07T14:30:00+00:00');
});
