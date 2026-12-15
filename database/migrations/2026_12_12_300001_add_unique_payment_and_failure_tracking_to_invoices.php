<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->unique('subscription_payment_id', 'invoices_subscription_payment_id_unique');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('invoice_generation_status', 32)->nullable()->after('invoice_id')->index();
            $table->string('invoice_generation_error', 500)->nullable()->after('invoice_generation_status');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn(['invoice_generation_status', 'invoice_generation_error']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_subscription_payment_id_unique');
        });
    }
};
