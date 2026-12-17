<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Enums;

enum IntegrationCategory: string
{
    case WEBHOOK = 'webhook';
    case AUTOMATION = 'automation';
    case COMMUNICATION = 'communication';
    case STORAGE = 'storage';
    case CRM = 'crm';
    case PAYMENT = 'payment';
    case ANALYTICS = 'analytics';
    case CUSTOM = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::WEBHOOK => 'Webhooks',
            self::AUTOMATION => 'Automation Platforms',
            self::COMMUNICATION => 'Communication',
            self::STORAGE => 'Storage & Databases',
            self::CRM => 'CRM & Marketing',
            self::PAYMENT => 'Payments',
            self::ANALYTICS => 'Analytics & Tracking',
            self::CUSTOM => 'Custom',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::WEBHOOK => 'heroicon-o-globe-alt',
            self::AUTOMATION => 'heroicon-o-cog-6-tooth',
            self::COMMUNICATION => 'heroicon-o-chat-bubble-left-right',
            self::STORAGE => 'heroicon-o-circle-stack',
            self::CRM => 'heroicon-o-user-group',
            self::PAYMENT => 'heroicon-o-credit-card',
            self::ANALYTICS => 'heroicon-o-chart-bar',
            self::CUSTOM => 'heroicon-o-puzzle-piece',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::WEBHOOK => 'primary',
            self::AUTOMATION => 'info',
            self::COMMUNICATION => 'success',
            self::STORAGE => 'warning',
            self::CRM => 'danger',
            self::PAYMENT => 'gray',
            self::ANALYTICS => 'info',
            self::CUSTOM => 'gray',
        };
    }
}
