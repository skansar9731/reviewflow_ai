<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_review_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('google_review_id')->unique()->constrained('google_reviews')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('language', 32)->default('English');
            $table->string('reply_style', 32)->default('Professional');
            $table->json('suggestions')->nullable();
            $table->text('draft_text')->nullable();
            $table->text('approved_text')->nullable();
            $table->string('approved_text_hash', 64)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('published_text')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('status', 32)->default('not_started')->index();
            $table->string('source_type', 24)->nullable();
            $table->string('ai_provider', 32)->nullable();
            $table->text('last_error')->nullable();
            $table->boolean('reconciliation_required')->default(false);
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_review_replies');
    }
};
