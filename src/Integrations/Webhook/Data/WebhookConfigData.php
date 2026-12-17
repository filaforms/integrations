<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Webhook\Data;

use FilaForms\Integrations\Enums\WebhookHttpMethod;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Attributes\Validation\Url;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Configuration for webhook integrations
 */
#[MapName(SnakeCaseMapper::class)]
class WebhookConfigData extends Data
{
    public function __construct(
        #[StringType, Url, Max(2048)]
        public string $url,

        public WebhookHttpMethod $method = WebhookHttpMethod::POST,

        public bool $signRequests = true,

        #[StringType, Max(255)]
        public ?string $secret = null,

        /** @var array<string, string> Custom headers to send with webhook */
        public array $headers = [],

        /** @var string[] Form field codes to include. Empty = all fields (backward compat). */
        public array $selectedFields = [],

        /** @var string[] Metadata keys to include (e.g., '_meta_submission_ip'). */
        public array $selectedMetadata = [],

        #[StringType, Max(100)]
        public string $contentType = 'application/json',

        public bool $verifySsl = true,

        public int $timeout = 30,
    ) {}

    public function shouldIncludeAllFields(): bool
    {
        return $this->selectedFields === [];
    }

    public function shouldIncludeSubmissionId(): bool
    {
        return $this->selectedMetadata === [] || in_array('_meta_submission_id', $this->selectedMetadata, true);
    }

    public function shouldIncludeSubmittedAt(): bool
    {
        return $this->selectedMetadata === [] || in_array('_meta_submission_date', $this->selectedMetadata, true);
    }
}
