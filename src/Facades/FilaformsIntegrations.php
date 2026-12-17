<?php

namespace FilaForms\Integrations\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \FilaForms\Integrations\FilaformsIntegrations
 */
class FilaformsIntegrations extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \FilaForms\Integrations\FilaformsIntegrations::class;
    }
}
