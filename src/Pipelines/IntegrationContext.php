<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Pipelines;

use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Contracts\IntegrationInterface;
use FilaForms\Integrations\Data\Integrations\IntegrationEventData;
use FilaForms\Integrations\Models\FormIntegration;

class IntegrationContext
{
    public function __construct(
        public FormIntegration $integration,
        public IntegrationEventData $eventData,
        public ?FormSubmission $submission = null,
        public ?IntegrationInterface $handler = null,
        public ?string $skipReason = null,
    ) {}

    public function skip(string $reason): self
    {
        $this->skipReason = $reason;

        return $this;
    }

    public function shouldProcess(): bool
    {
        return $this->skipReason === null;
    }
}
