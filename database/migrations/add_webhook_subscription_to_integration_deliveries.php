<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = config('filaforms.database.table_names.integration_deliveries', 'integration_deliveries');

        Schema::table($table, function (Blueprint $blueprint): void {
            $blueprint->foreignUlid('webhook_subscription_id')
                ->nullable()
                ->after('form_integration_id')
                ->constrained('webhook_subscriptions')
                ->cascadeOnDelete();
        });

        Schema::table($table, function (Blueprint $blueprint): void {
            $blueprint->foreignUlid('form_integration_id')
                ->nullable()
                ->change();
        });
    }
};
