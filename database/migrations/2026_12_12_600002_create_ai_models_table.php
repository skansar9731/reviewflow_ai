<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 24)->index();
            $table->string('model_id', 120);
            $table->string('display_name', 120);
            $table->boolean('is_active')->default(false);
            $table->boolean('is_enabled')->default(true);
            $table->string('verification_status', 24)->default('untested');
            $table->string('health_status', 24)->default('unknown');
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->string('last_error_category', 48)->nullable();
            $table->string('last_error_message', 255)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['provider', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_models');
    }
};
