<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('google_business_location_id')->constrained('google_business_locations')->cascadeOnDelete();
            $table->string('google_review_id', 255);
            $table->string('reviewer_name', 200)->nullable();
            $table->unsignedTinyInteger('star_rating')->default(5)->index();
            $table->text('comment')->nullable();
            $table->timestamp('google_created_at')->nullable()->index();
            $table->timestamp('google_updated_at')->nullable();
            $table->text('review_reply_comment')->nullable();
            $table->timestamp('review_reply_updated_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['google_business_location_id', 'google_review_id'], 'gr_location_review_unique');
            $table->index(['business_id', 'google_created_at'], 'gr_business_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_reviews');
    }
};
