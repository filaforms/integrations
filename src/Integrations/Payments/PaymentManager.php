<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments;

use Closure;
use InvalidArgumentException;

class PaymentManager
{
    /** @var array<string, Closure> */
    protected array $drivers = [];

    /** @var array<string, AbstractPaymentDriver> */
    protected array $resolved = [];

    public function extend(string $name, Closure $callback): void
    {
        $this->drivers[$name] = $callback;
    }

    public function driver(string $name): AbstractPaymentDriver
    {
        if (! $this->has($name)) {
            throw new InvalidArgumentException(sprintf('Payment driver [%s] is not registered.', $name));
        }

        return $this->resolved[$name] ??= call_user_func($this->drivers[$name]);
    }

    public function has(string $name): bool
    {
        return isset($this->drivers[$name]);
    }

    /** @return array<string> */
    public function available(): array
    {
        return array_keys($this->drivers);
    }
}
