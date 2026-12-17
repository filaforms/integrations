<?php

declare(strict_types=1);

use FilaForms\Integrations\Integrations\Webhook\Data\WebhookConfigData;

it('identifies system fields in selectedMetadata', function (): void {
    $config = WebhookConfigData::from([
        'url' => 'https://example.com/hook',
        'selected_metadata' => ['_meta_submission_id', '_meta_submission_date'],
    ]);

    expect($config->shouldIncludeSubmissionId())->toBeTrue();
    expect($config->shouldIncludeSubmittedAt())->toBeTrue();
});

it('includes all system fields when selectedMetadata is empty (backward compat)', function (): void {
    $config = WebhookConfigData::from([
        'url' => 'https://example.com/hook',
        'selected_metadata' => [],
    ]);

    expect($config->shouldIncludeSubmissionId())->toBeTrue();
    expect($config->shouldIncludeSubmittedAt())->toBeTrue();
});

it('includes only specified system fields when selectedMetadata is set', function (): void {
    $config = WebhookConfigData::from([
        'url' => 'https://example.com/hook',
        'selected_metadata' => ['_meta_submission_id'],
    ]);

    expect($config->shouldIncludeSubmissionId())->toBeTrue();
    expect($config->shouldIncludeSubmittedAt())->toBeFalse();
});

it('includes all system fields by default when selectedMetadata is not provided', function (): void {
    $config = WebhookConfigData::from([
        'url' => 'https://example.com/hook',
    ]);

    expect($config->shouldIncludeSubmissionId())->toBeTrue();
    expect($config->shouldIncludeSubmittedAt())->toBeTrue();
});
