<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_business_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('google_business_connection_id')->constrained('google_business_connections')->cascadeOnDelete();
            $table->string('google_account_name', 150);
            $table->string('google_location_name', 200);
            $table->string('location_title', 255);
            $table->string('store_code', 100)->nullable();
            $table->boolean('is_selected')->default(false)->index();
            $table->string('sync_status', 32)->default('idle')->index();
            $table->string('last_sync_error', 500)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'google_location_name'], 'gbl_business_location_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_business_locations');
    }
};
