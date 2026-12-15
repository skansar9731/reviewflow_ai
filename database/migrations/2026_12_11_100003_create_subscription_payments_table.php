<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('business_subscription_id')->constrained('business_subscriptions')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('INR');
            $table->string('payment_method', 32)->default('cash');
            $table->string('payment_status', 32)->default('pending')->index();
            $table->date('payment_date')->nullable();
            $table->string('reference_id', 120)->nullable()->index();
            $table->string('gateway', 32)->default('manual');
            $table->string('gateway_order_id', 120)->nullable()->index();
            $table->string('gateway_payment_id', 120)->nullable()->unique();
            $table->string('gateway_signature', 255)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'payment_status'], 'sp_business_payment_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
