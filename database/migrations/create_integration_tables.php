<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_connections', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->ulid('tenant_id')->nullable()->index();
            $table->string('provider', 50)->index();
            $table->string('label');
            $table->text('credentials')->nullable();
            $table->string('account_identifier')->nullable();
            $table->json('scopes')->nullable();
            $table->string('status', 20)->default('connected');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'provider']);
            $table->index(['tenant_id', 'provider']);
        });

        Schema::create(config('filaforms.database.table_names.form_integrations', 'form_integrations'), function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('form_id')
                ->constrained(config('filaforms.database.table_names.forms', 'forms'))
                ->cascadeOnDelete();

            $table->foreignUlid('connection_id')
                ->nullable()
                ->constrained('integration_connections')
                ->nullOnDelete();

            $table->string('integration_key', 50);
            $table->string('name');
            $table->json('config');
            $table->json('field_mapping')->nullable();
            $table->json('events');
            $table->json('meta')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['form_id', 'is_active']);
            $table->index('integration_key');
        });

        Schema::create(config('filaforms.database.table_names.integration_deliveries', 'integration_deliveries'), function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->foreignUlid('form_integration_id')
                ->constrained(config('filaforms.database.table_names.form_integrations', 'form_integrations'))
                ->cascadeOnDelete();

            $table->ulid('submission_id')->nullable()->index();
            $table->string('event_type', 50);
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('max_attempts')->default(8);
            $table->json('request_payload')->nullable();
            $table->json('request_headers')->nullable();
            $table->unsignedInteger('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->json('response_headers')->nullable();
            $table->text('error_message')->nullable();
            $table->string('error_code', 50)->nullable();
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('form_integration_id');
            $table->index(['status', 'next_retry_at']);
            $table->index(['form_integration_id', 'created_at']);
        });
    }
};
