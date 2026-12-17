<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_submission_payments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('form_submission_id')->constrained('form_submissions')->cascadeOnDelete();

            $table->string('provider', 30);
            $table->string('status', 20);
            $table->string('provider_session_id');
            $table->unsignedInteger('amount');
            $table->string('currency', 3);
            $table->json('provider_metadata')->nullable();
            $table->timestamps();

            $table->index('provider_session_id');
            $table->index(['form_submission_id', 'status']);
        });
    }
};
