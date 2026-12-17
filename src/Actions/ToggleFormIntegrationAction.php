<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Actions;

use FilaForms\Integrations\Models\FormIntegration;

class ToggleFormIntegrationAction
{
    public function execute(string $integrationId): FormIntegration
    {
        $integration = FormIntegration::findOrFail($integrationId);

        $integration->update([
            'is_active' => ! $integration->is_active,
        ]);

        return $integration->fresh();
    }
}
