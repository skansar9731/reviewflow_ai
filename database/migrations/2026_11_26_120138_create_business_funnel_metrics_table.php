<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('business_funnel_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 50);
            $table->date('event_date');
            $table->unsignedBigInteger('event_count')->default(0);
            $table->timestamps();

            $table->unique(['business_id', 'event_type', 'event_date'], 'bfm_business_type_date_unique');
            $table->index(['business_id', 'event_date'], 'bfm_business_date_index');
            $table->index(['event_date', 'event_type'], 'bfm_date_type_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_funnel_metrics');
    }
};
