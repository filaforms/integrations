<?php

namespace FilaForms\Integrations\Commands;

use Illuminate\Console\Command;

class FilaformsIntegrationsCommand extends Command
{
    public $signature = 'filaforms-integrations';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
