<?php

namespace Tests\Feature;

use App\Models\AiProviderLog;
use App\Models\AiProviderSetting;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\GoogleBusinessConnection;
use App\Models\GoogleBusinessLocation;
use App\Models\GoogleReview;
use App\Models\GoogleReviewReply;
use App\Models\Invoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase10SecurityAndQaTest extends TestCase
{
    use RefreshDatabase;

    private function createBusinessFor(User $owner, string $name = 'Tenant A'): Business
    {
        return Business::create([
            'owner_id' => $owner->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(),
            'category' => 'Professional Services',
            'google_review_url' => 'https://g.page/r/example/review',
            'status' => Business::STATUS_ACTIVE,
        ]);
    }

    public function test_customer_cannot_access_another_business_or_invoice_or_google_resources(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();
        grantUserSubscription($ownerA);
        grantUserSubscription($ownerB);

        $businessB = $this->createBusinessFor($ownerB, 'Tenant B');

        $connectionB = GoogleBusinessConnection::create([
            'business_id' => $businessB->id,
            'user_id' => $ownerB->id,
            'access_token' => 'secret-token-b',
            'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
            'granted_scopes' => 'https://www.googleapis.com/auth/business.manage',
        ]);

        $locationB = GoogleBusinessLocation::create([
            'business_id' => $businessB->id,
            'google_business_connection_id' => $connectionB->id,
            'google_account_name' => 'accounts/222',
            'google_location_name' => 'locations/333',
            'location_title' => 'Branch B',
            'is_selected' => true,
        ]);

        $reviewB = GoogleReview::create([
            'business_id' => $businessB->id,
            'google_business_location_id' => $locationB->id,
            'google_review_id' => 'rev_b_1',
            'star_rating' => 5,
            'comment' => 'Great!',
        ]);

        $invoiceB = Invoice::create([
            'invoice_number' => 'GSM/26-27/0001',
            'financial_year' => '2026-27',
            'sequence_number' => 1,
            'invoice_date' => now()->toDateString(),
            'invoice_type' => Invoice::TYPE_TAX_INVOICE,
            'user_id' => $ownerB->id,
            'business_id' => $businessB->id,
            'supplier_legal_name' => 'GSM Digital Solutions',
            'supplier_trade_name' => 'GSM Digital Solutions',
            'supplier_gstin' => '27ABCDE1234F1Z5',
            'supplier_address' => 'Mumbai',
            'supplier_state' => 'Maharashtra',
            'supplier_state_code' => '27',
            'supplier_pin_code' => '400001',
            'supplier_email' => 'billing@example.com',
            'customer_name' => 'Owner B',
            'currency' => 'INR',
            'subtotal' => 1000.00,
            'discount_amount' => 0.00,
            'taxable_amount' => 1000.00,
            'cgst_rate' => 9.00,
            'cgst_amount' => 90.00,
            'sgst_rate' => 9.00,
            'sgst_amount' => 90.00,
            'igst_rate' => 0.00,
            'igst_amount' => 0.00,
            'total_gst_amount' => 180.00,
            'grand_total' => 1180.00,
            'amount_paid' => 1180.00,
            'balance_due' => 0.00,
            'payment_status' => Invoice::PAYMENT_PAID,
            'invoice_status' => Invoice::STATUS_PAID,
            'sac_code' => '998314',
            'gst_rate' => 18.00,
            'tax_treatment' => 'intra_state',
        ]);

        // Cross-tenant business & QR isolation
        $this->actingAs($ownerA)->get(route('businesses.show', $businessB))->assertForbidden();
        $this->actingAs($ownerA)->get(route('businesses.edit', $businessB))->assertForbidden();
        $this->actingAs($ownerA)->get(route('businesses.qr.show', $businessB))->assertForbidden();

        // Cross-tenant invoice & PDF isolation
        $this->actingAs($ownerA)->get(route('invoices.pdf', $invoiceB))->assertForbidden();
        $this->actingAs($ownerA)->get(route('invoices.download', $invoiceB))->assertForbidden();

        // Cross-tenant Google isolation
        $this->actingAs($ownerA)->post(route('google-reviews.sync', $businessB))->assertForbidden();
        $this->actingAs($ownerA)->post(route('google-reviews.replies.generate', [$businessB, $reviewB]), [
            'language' => 'English',
            'reply_style' => 'Professional',
        ])->assertForbidden();
        $this->actingAs($ownerA)->post(route('google-reviews.replies.publish', [$businessB, $reviewB]))->assertForbidden();
    }

    public function test_non_admin_cannot_access_super_admin_routes_and_admin_sees_operational_analytics(): void
    {
        $customer = User::factory()->create(['email' => 'regular@example.com']);
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        config(['reviewflow.super_admin_emails' => ['admin@example.com']]);

        $adminRoutes = [
            route('admin.dashboard'),
            route('admin.ai-settings.index'),
            route('admin.billing.index'),
            route('admin.settings.gst.edit'),
            route('admin.subscriptions.index'),
            route('admin.plans.index'),
        ];

        foreach ($adminRoutes as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }

        AiProviderLog::create([
            'provider' => 'gemini',
            'model_id' => 'gemini-2.5-flash',
            'operation_type' => 'review_draft',
            'success' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('AI, Google &amp; Invoicing Operations', false)
            ->assertSee('AI Calls (7d)')
            ->assertSee('Google Connected')
            ->assertSee('Invoices (Paid)');
    }

    public function test_unapproved_google_reply_cannot_publish_and_forged_razorpay_signature_is_rejected(): void
    {
        Http::fake();
        $owner = User::factory()->create();
        $business = $this->createBusinessFor($owner, 'Safe Biz');

        $connection = GoogleBusinessConnection::create([
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'access_token' => 'secret-oauth-token',
            'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
            'granted_scopes' => 'https://www.googleapis.com/auth/business.manage',
        ]);

        $location = GoogleBusinessLocation::create([
            'business_id' => $business->id,
            'google_business_connection_id' => $connection->id,
            'google_account_name' => 'accounts/111',
            'google_location_name' => 'locations/111',
            'location_title' => 'Main',
            'is_selected' => true,
        ]);

        $review = GoogleReview::create([
            'business_id' => $business->id,
            'google_business_location_id' => $location->id,
            'google_review_id' => 'rev_1',
            'star_rating' => 5,
            'comment' => 'Great!',
        ]);

        GoogleReviewReply::create([
            'business_id' => $business->id,
            'google_review_id' => $review->id,
            'user_id' => $owner->id,
            'draft_text' => 'Unapproved reply',
            'status' => GoogleReviewReply::STATUS_DRAFT,
        ]);

        $this->actingAs($owner)
            ->post(route('google-reviews.replies.publish', [$business, $review]))
            ->assertRedirect()
            ->assertSessionHas('error');

        Http::assertNothingSent();

        // Forged Razorpay verification must be rejected
        config([
            'services.razorpay.enabled' => true,
            'services.razorpay.key_id' => 'rzp_test_key',
            'services.razorpay.key_secret' => 'rzp_test_secret',
        ]);

        $plan = SubscriptionPlan::query()->first() ?? SubscriptionPlan::create([
            'name' => 'Monthly',
            'slug' => 'monthly',
            'duration_months' => 1,
            'price' => 499,
            'currency' => 'INR',
            'is_active' => true,
        ]);

        $subscription = BusinessSubscription::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'starts_at' => now()->toDateString(),
            'expires_at' => now()->addMonth()->toDateString(),
            'status' => BusinessSubscription::STATUS_PENDING,
            'payment_status' => BusinessSubscription::PAYMENT_PENDING,
            'payment_method' => 'razorpay',
            'amount' => 499,
            'currency' => 'INR',
        ]);

        SubscriptionPayment::create([
            'business_subscription_id' => $subscription->id,
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'payment_method' => 'razorpay',
            'amount' => 499,
            'currency' => 'INR',
            'status' => SubscriptionPayment::STATUS_PENDING,
            'gateway_order_id' => 'order_forged',
        ]);

        $this->actingAs($owner)
            ->post(route('subscription.verify'), [
                'business_subscription_id' => $subscription->id,
                'razorpay_order_id' => 'order_forged',
                'razorpay_payment_id' => 'pay_forged',
                'razorpay_signature' => 'forged_sig',
            ])
            ->assertStatus(302)
            ->assertSessionHas('error');

        $this->assertNotSame(BusinessSubscription::STATUS_ACTIVE, $subscription->fresh()->status);
        $this->assertSame(BusinessSubscription::PAYMENT_FAILED, $subscription->fresh()->payment_status);
    }

    public function test_public_qr_review_flow_and_ai_fallback_work_without_exposing_credentials(): void
    {
        AiProviderSetting::create([
            'primary_provider' => 'gemini',
            'fallback_enabled' => true,
            'gemini_enabled' => true,
            'gemini_api_key' => 'AIzaTopSecretDoNotExpose9999',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Server error']], 500),
        ]);

        $owner = User::factory()->create();
        $business = $this->createBusinessFor($owner, 'Bright Dental');

        $this->get(route('public.review.show', $business->slug))
            ->assertOk()
            ->assertSee('Bright Dental')
            ->assertDontSee('AIzaTopSecretDoNotExpose9999');

        $this->followingRedirects()
            ->post(route('public.review.continue', $business->slug), [
                'topics' => ['Service quality'],
            ])
            ->assertOk()
            ->assertSee('Bright Dental')
            ->assertDontSee('AIzaTopSecretDoNotExpose9999');

        $this->postJson(route('public.review.handoff', $business->slug))
            ->assertNoContent();
    }
}
