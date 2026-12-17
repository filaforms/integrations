<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Enums;

enum PaymentEventType: string
{
    case SUCCEEDED = 'payment.succeeded';
    case FAILED = 'payment.failed';
    case REFUNDED = 'payment.refunded';
    case UNKNOWN = 'payment.unknown';

    public function label(): string
    {
        return match ($this) {
            self::SUCCEEDED => 'Payment Succeeded',
            self::FAILED => 'Payment Failed',
            self::REFUNDED => 'Payment Refunded',
            self::UNKNOWN => 'Unknown Event',
        };
    }
}
