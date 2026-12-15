<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->unsignedSmallInteger('duration_months');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 10)->default('INR');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('subscription_plans')->insertOrIgnore([
            [
                'name' => 'Monthly',
                'slug' => 'monthly',
                'duration_months' => 1,
                'price' => 499.00,
                'currency' => 'INR',
                'description' => '1-month flexible access to QR review collection and AI suggestions.',
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Quarterly',
                'slug' => 'quarterly',
                'duration_months' => 3,
                'price' => 1399.00,
                'currency' => 'INR',
                'description' => '3-month plan for growing businesses.',
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Half-Yearly',
                'slug' => 'half-yearly',
                'duration_months' => 6,
                'price' => 2599.00,
                'currency' => 'INR',
                'description' => '6-month value plan with sustained review growth.',
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Yearly',
                'slug' => 'yearly',
                'duration_months' => 12,
                'price' => 4799.00,
                'currency' => 'INR',
                'description' => '12-month annual plan with maximum savings.',
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
