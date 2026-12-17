<?php

declare(strict_types=1);

use FilaForms\Integrations\Integrations\Payments\PaymentManager;
use FilaForms\Integrations\Integrations\Payments\Stripe\StripePaymentDriver;

it('registers stripe driver from config during boot', function (): void {
    $manager = app(PaymentManager::class);

    expect($manager->has('stripe'))->toBeTrue();
    expect($manager->driver('stripe'))->toBeInstanceOf(StripePaymentDriver::class);
});

it('exposes available providers', function (): void {
    $manager = app(PaymentManager::class);

    expect($manager->available())->toContain('stripe');
});

it('registers the payment return route', function (): void {
    $route = app('router')->getRoutes()->getByName('filaforms.payment.return');

    expect($route)->not->toBeNull();
    expect($route->uri())->toBe('filaforms/payment/{provider}/return/{submission}');
});

it('registers the stripe webhook route', function (): void {
    $route = app('router')->getRoutes()->getByName('filaforms.webhooks.stripe');

    expect($route)->not->toBeNull();
    expect($route->uri())->toBe('filaforms/webhooks/stripe');
});
