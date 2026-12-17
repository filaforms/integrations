<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_subscriptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('form_id')->constrained()->cascadeOnDelete();
            $table->string('target_url');
            $table->string('event')->default('submission.created');
            $table->string('platform')->nullable();
            $table->json('filters')->nullable();
            $table->timestamps();

            $table->index('form_id');
            $table->index(['form_id', 'event']);
            $table->index('platform');
        });
    }
};
