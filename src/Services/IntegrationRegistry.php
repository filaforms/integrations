<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Services;

use FilaForms\Integrations\Contracts\IntegrationInterface;
use FilaForms\Integrations\Enums\IntegrationCategory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use Illuminate\Support\Collection;

class IntegrationRegistry
{
    /**
     * @var Collection<string, IntegrationInterface>
     */
    private Collection $integrations;

    public function __construct()
    {
        $this->integrations = collect();
    }

    /**
     * @param  class-string<IntegrationInterface>  $class
     */
    public function register(string $class): void
    {
        $integration = app($class);
        $this->integrations->put($integration->getKey(), $integration);
    }

    public function registerInstance(IntegrationInterface $integration): void
    {
        $this->integrations->put($integration->getKey(), $integration);
    }

    public function get(string $key): ?IntegrationInterface
    {
        return $this->integrations->get($key);
    }

    public function has(string $key): bool
    {
        return $this->integrations->has($key);
    }

    /**
     * @return Collection<string, IntegrationInterface>
     */
    public function all(): Collection
    {
        return $this->integrations;
    }

    /**
     * @return array<string>
     */
    public function keys(): array
    {
        return $this->integrations->keys()->all();
    }

    /**
     * @return Collection<string, IntegrationInterface>
     */
    public function byCategory(IntegrationCategory $category): Collection
    {
        return $this->integrations->filter(
            fn (IntegrationInterface $integration): bool => $integration->getCategory() === $category
        );
    }

    /**
     * @return Collection<string, IntegrationInterface>
     */
    public function forEvent(IntegrationEvent $event): Collection
    {
        return $this->integrations->filter(
            fn (IntegrationInterface $integration): bool => in_array($event, $integration->getSupportedEvents(), true)
        );
    }

    /**
     * @return Collection<string, Collection<int, IntegrationInterface>>
     */
    public function groupedByCategory(): Collection
    {
        return $this->integrations->groupBy(
            fn (IntegrationInterface $integration) => $integration->getCategory()->value
        );
    }

    /**
     * @return array<string, string>
     */
    public function getSelectOptions(): array
    {
        return $this->integrations
            ->mapWithKeys(fn (IntegrationInterface $integration): array => [
                $integration->getKey() => $integration->getName(),
            ])
            ->all();
    }

    public function count(): int
    {
        return $this->integrations->count();
    }
}
