<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 64)->unique();
            $table->string('financial_year', 16)->index();
            $table->unsignedBigInteger('sequence_number');
            $table->date('invoice_date')->index();
            $table->string('invoice_type', 32)->default('tax_invoice')->index();

            // Supplier Business GST Settings Snapshot (immutable once recorded)
            $table->foreignId('platform_gst_setting_id')->nullable()->constrained('platform_gst_settings')->nullOnDelete();
            $table->string('supplier_legal_name', 200);
            $table->string('supplier_trade_name', 200)->nullable();
            $table->string('supplier_gstin', 15)->nullable();
            $table->text('supplier_address')->nullable();
            $table->string('supplier_state', 100)->nullable();
            $table->string('supplier_state_code', 2)->nullable();
            $table->string('supplier_pin_code', 10)->nullable();
            $table->string('supplier_email', 150)->nullable();
            $table->string('supplier_phone', 30)->nullable();
            $table->string('supplier_country', 100)->default('India');
            $table->json('supplier_snapshot')->nullable();

            // Customer & Business References + Immutable Snapshots
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->foreignId('business_subscription_id')->nullable()->constrained('business_subscriptions')->nullOnDelete();
            $table->foreignId('subscription_payment_id')->nullable()->constrained('subscription_payments')->nullOnDelete();
            $table->string('customer_name', 200);
            $table->string('customer_email', 150)->nullable();
            $table->string('customer_gstin', 15)->nullable();
            $table->text('customer_billing_address')->nullable();
            $table->string('customer_state', 100)->nullable();
            $table->string('customer_state_code', 2)->nullable();
            $table->json('customer_snapshot')->nullable();

            // Monetary & Tax Snapshots (decimal only, never float)
            $table->string('currency', 10)->default('INR');
            $table->decimal('taxable_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('total_gst_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2)->default(0);
            $table->string('sac_code', 20)->nullable();
            $table->decimal('gst_rate', 5, 2)->nullable();
            $table->string('tax_treatment', 40)->nullable();
            $table->json('tax_snapshot')->nullable();

            // Statuses & Audit
            $table->string('payment_status', 32)->default('unpaid')->index();
            $table->string('invoice_status', 32)->default('draft')->index();
            $table->string('payment_reference', 120)->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'invoice_status'], 'inv_business_status_idx');
            $table->index(['financial_year', 'sequence_number'], 'inv_fy_seq_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
