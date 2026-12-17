<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Enums;

enum ConnectionStatus: string
{
    case Pending = 'pending';
    case Connected = 'connected';
    case Expired = 'expired';
    case Error = 'error';
    case Disconnected = 'disconnected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Connected => 'Connected',
            self::Expired => 'Expired',
            self::Error => 'Error',
            self::Disconnected => 'Disconnected',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Connected => 'success',
            self::Expired => 'warning',
            self::Error => 'danger',
            self::Disconnected => 'gray',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'heroicon-o-ellipsis-horizontal-circle',
            self::Connected => 'heroicon-o-check-circle',
            self::Expired => 'heroicon-o-clock',
            self::Error => 'heroicon-o-exclamation-triangle',
            self::Disconnected => 'heroicon-o-no-symbol',
        };
    }
}
