<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Actions;

use FilaForms\Integrations\Models\FormIntegration;

class DeleteFormIntegrationAction
{
    public function execute(string $integrationId): void
    {
        $integration = FormIntegration::findOrFail($integrationId);

        $integration->deliveries()->delete();
        $integration->delete();
    }
}
