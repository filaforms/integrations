<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Enums;

enum PaymentStatus: string
{
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
    case REFUNDED = 'refunded';
    case PENDING = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::SUCCEEDED => 'Succeeded',
            self::FAILED => 'Failed',
            self::REFUNDED => 'Refunded',
            self::PENDING => 'Pending',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SUCCEEDED => 'success',
            self::FAILED => 'danger',
            self::REFUNDED => 'warning',
            self::PENDING => 'gray',
        };
    }
}
