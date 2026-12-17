<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webhook_subscriptions', function (Blueprint $table): void {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        $forms = config('filaforms.database.table_names.forms', 'forms');

        DB::table('webhook_subscriptions')
            ->whereNull('user_id')
            ->update([
                'user_id' => DB::table($forms)
                    ->select('user_id')
                    ->whereColumn($forms.'.id', 'webhook_subscriptions.form_id'),
            ]);
    }
};
