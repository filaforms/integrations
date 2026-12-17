<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data\Integrations;

use FilaForms\Integrations\Enums\IntegrationEvent;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class IntegrationEventData extends Data
{
    public function __construct(
        public IntegrationEvent $type,
        public string $timestamp,
        public string $formId,
        public string $formName,
        public ?string $formKey = null,

        /** @var array<string, mixed> */
        public array $data = [],

        /** @var array<string, mixed>|null */
        public ?array $metadata = null,

        public ?string $submissionId = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toWebhookPayload(
        bool $includeSubmissionId = true,
        bool $includeSubmittedAt = true,
    ): array {
        $submission = [
            'fields' => $this->data,
        ];

        if ($includeSubmissionId) {
            $submission['id'] = $this->submissionId;
        }

        if ($includeSubmittedAt) {
            $submission['submitted_at'] = $this->metadata['submitted_at'] ?? $this->timestamp;
        }

        return [
            'type' => $this->type->value,
            'timestamp' => $this->timestamp,
            'data' => [
                'form' => [
                    'id' => $this->formId,
                    'name' => $this->formName,
                    'key' => $this->formKey,
                ],
                'submission' => $submission,
            ],
        ];
    }

    public static function fromSubmission(
        IntegrationEvent $eventType,
        mixed $form,
        mixed $submission,
    ): self {
        $data = $submission->data;
        $customFields = $data['custom_fields'] ?? [];
        $storedMetadata = $data['metadata'] ?? null;

        return new self(
            type: $eventType,
            timestamp: now()->toIso8601String(),
            formId: (string) $form->id,
            formName: $form->name,
            formKey: $form->slug ?? null,
            data: $customFields,
            metadata: [
                'ip' => $storedMetadata['ip'] ?? request()->ip() ?? 'unknown',
                'user_agent' => $storedMetadata['user_agent'] ?? request()->userAgent() ?? 'unknown',
                'referrer' => $storedMetadata['referrer'] ?? request()->header('referer'),
                'submitted_at' => $submission->created_at?->toIso8601String(),
            ],
            submissionId: (string) $submission->id,
        );
    }
}
