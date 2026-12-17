<?php

declare(strict_types=1);

use FilaForms\Integrations\Integrations\Payments\AbstractPaymentDriver;
use FilaForms\Integrations\Integrations\Payments\PaymentManager;

it('registers and resolves a payment driver', function (): void {
    $manager = new PaymentManager;

    $driver = Mockery::mock(AbstractPaymentDriver::class);

    $manager->extend('test', fn () => $driver);

    expect($manager->has('test'))->toBeTrue()
        ->and($manager->has('nonexistent'))->toBeFalse()
        ->and($manager->driver('test'))->toBe($driver);
});

it('lists available driver keys', function (): void {
    $manager = new PaymentManager;

    $driver = Mockery::mock(AbstractPaymentDriver::class);

    $manager->extend('stripe', fn () => $driver);
    $manager->extend('mollie', fn () => $driver);

    expect($manager->available())->toBe(['stripe', 'mollie']);
});

it('caches resolved driver instances', function (): void {
    $manager = new PaymentManager;
    $callCount = 0;

    $driver = Mockery::mock(AbstractPaymentDriver::class);

    $manager->extend('stripe', function () use ($driver, &$callCount) {
        $callCount++;

        return $driver;
    });

    $manager->driver('stripe');
    $manager->driver('stripe');

    expect($callCount)->toBe(1);
});

it('throws for unregistered driver', function (): void {
    $manager = new PaymentManager;
    $manager->driver('nonexistent');
})->throws(InvalidArgumentException::class);
