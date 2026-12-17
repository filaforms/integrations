<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Database\Factories;

use FilaForms\Core\Database\Factories\FormFactory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use FilaForms\Integrations\Models\FormIntegration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Generic factory for form integrations
 *
 * @extends Factory<FormIntegration>
 */
class FormIntegrationFactory extends Factory
{
    protected $model = FormIntegration::class;

    public function definition(): array
    {
        return [
            'form_id' => FormFactory::new(),
            'integration_key' => 'webhook',
            'name' => $this->faker->words(2, true).' Integration',
            'config' => [],
            'events' => [IntegrationEvent::SUBMISSION_CREATED->value],
            'is_active' => true,
            'position' => 0,
        ];
    }

    /**
     * Configure as inactive integration
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Configure with specific integration key
     */
    public function forIntegration(string $integrationKey): static
    {
        return $this->state(fn (array $attributes): array => [
            'integration_key' => $integrationKey,
        ]);
    }

    /**
     * Configure with specific events
     *
     * @param  array<IntegrationEvent>  $events
     */
    public function forEvents(array $events): static
    {
        return $this->state(fn (array $attributes): array => [
            'events' => array_map(fn (IntegrationEvent $event): string => $event->value, $events),
        ]);
    }

    /**
     * Configure with custom config array
     *
     * @param  array<string, mixed>  $config
     */
    public function withConfig(array $config): static
    {
        return $this->state(fn (array $attributes): array => [
            'config' => $config,
        ]);
    }
}
