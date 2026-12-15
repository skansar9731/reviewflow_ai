<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_gst_settings', function (Blueprint $table) {
            $table->id();

            // Business & GST Supplier Details (entered by Super Admin; never hardcoded)
            $table->string('legal_business_name', 200)->nullable();
            $table->string('trade_name', 200)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->text('registered_address')->nullable();
            $table->string('state', 100)->nullable();
            $table->string('state_code', 2)->nullable();
            $table->string('pin_code', 10)->nullable();
            $table->string('business_email', 150)->nullable();
            $table->string('business_phone', 30)->nullable();
            $table->string('country', 100)->default('India');

            // Invoice Numbering & Presentation Configuration
            $table->string('invoice_prefix', 20)->default('GSM');
            $table->string('financial_year', 16)->nullable();
            $table->unsignedInteger('starting_sequence')->default(1);
            $table->unsignedTinyInteger('number_padding')->default(4);
            $table->string('reset_policy', 32)->default('financial_year');
            $table->string('currency', 10)->default('INR');
            $table->string('default_payment_terms', 255)->nullable();
            $table->string('signatory_name', 150)->nullable();
            $table->string('signatory_designation', 150)->nullable();
            $table->text('invoice_footer_notes')->nullable();

            // GST Tax Configuration (configurable after CA confirmation)
            $table->string('sac_code', 20)->nullable();
            $table->decimal('gst_rate', 5, 2)->nullable();
            $table->decimal('cgst_rate', 5, 2)->nullable();
            $table->decimal('sgst_rate', 5, 2)->nullable();
            $table->decimal('igst_rate', 5, 2)->nullable();
            $table->string('tax_treatment', 40)->default('auto_pos');
            $table->boolean('tax_applicable')->default(false);
            $table->date('tax_effective_from')->nullable();
            $table->text('tax_notes')->nullable();

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_gst_settings');
    }
};
