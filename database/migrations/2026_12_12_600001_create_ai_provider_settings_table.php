<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_provider_settings', function (Blueprint $table) {
            $table->id();
            $table->string('primary_provider', 24)->default('fallback');
            $table->string('secondary_provider', 24)->nullable();
            $table->boolean('fallback_enabled')->default(true);
            $table->boolean('gemini_enabled')->default(true);
            $table->boolean('openai_enabled')->default(true);
            $table->text('gemini_api_key')->nullable();
            $table->text('openai_api_key')->nullable();
            $table->string('openai_base_url', 255)->nullable();
            $table->unsignedSmallInteger('request_timeout')->default(12);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_provider_settings');
    }
};
