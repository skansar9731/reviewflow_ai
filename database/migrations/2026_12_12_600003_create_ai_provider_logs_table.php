<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_provider_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 24)->index();
            $table->string('model_id', 120)->nullable();
            $table->string('operation_type', 48)->index();
            $table->boolean('success')->default(false);
            $table->string('failure_category', 48)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_provider_logs');
    }
};
