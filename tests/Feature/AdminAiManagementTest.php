<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\AiProviderLog;
use App\Models\AiProviderSetting;
use App\Models\Business;
use App\Models\GoogleReview;
use App\Models\User;
use App\Services\AI\AiConfigurationService;
use App\Services\AI\ReviewDraftContext;
use App\Services\AI\ReviewDraftService;
use App\Services\Google\GoogleReviewReplyAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAiManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        $admin = User::factory()->create(['email' => 'superadmin@example.com']);
        config(['reviewflow.super_admin_emails' => ['superadmin@example.com']]);

        return $admin;
    }

    public function test_super_admin_can_view_ai_settings_and_non_admin_is_denied(): void
    {
        $customer = User::factory()->create(['email' => 'customer@example.com']);
        $admin = $this->createSuperAdmin();

        $this->actingAs($customer)
            ->get(route('admin.ai-settings.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.ai-settings.index'))
            ->assertOk()
            ->assertSee('AI Provider &amp; Model Management', false);
    }

    public function test_api_keys_are_encrypted_masked_never_exposed_and_not_overwritten_by_blank_submit(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)->put(route('admin.ai-settings.update'), [
            'primary_provider' => 'gemini',
            'secondary_provider' => 'openai',
            'fallback_enabled' => '1',
            'gemini_enabled' => '1',
            'openai_enabled' => '1',
            'gemini_api_key' => 'AIzaSuperSecretGeminiKey1234',
            'openai_api_key' => 'sk-SuperSecretOpenAiKey9876',
            'request_timeout' => 15,
        ])->assertRedirect(route('admin.ai-settings.index'));

        $response = $this->actingAs($admin)->get(route('admin.ai-settings.index'));
        $response->assertOk()
            ->assertSee('••••••••1234')
            ->assertSee('••••••••9876')
            ->assertDontSee('AIzaSuperSecretGeminiKey1234')
            ->assertDontSee('sk-SuperSecretOpenAiKey9876');

        // Blank submission must preserve existing encrypted keys
        $this->actingAs($admin)->put(route('admin.ai-settings.update'), [
            'primary_provider' => 'gemini',
            'secondary_provider' => 'openai',
            'fallback_enabled' => '1',
            'gemini_enabled' => '1',
            'openai_enabled' => '1',
            'gemini_api_key' => '',
            'openai_api_key' => '',
            'request_timeout' => 12,
        ])->assertRedirect(route('admin.ai-settings.index'));

        $config = app(AiConfigurationService::class);
        $this->assertSame('AIzaSuperSecretGeminiKey1234', $config->apiKey('gemini'));
        $this->assertSame('sk-SuperSecretOpenAiKey9876', $config->apiKey('openai'));
    }

    public function test_health_check_verifies_model_without_auto_activating_and_activation_requires_verification(): void
    {
        $admin = $this->createSuperAdmin();
        app(AiConfigurationService::class)->ensureCatalogSeeded();

        AiProviderSetting::create([
            'primary_provider' => 'gemini',
            'gemini_enabled' => true,
            'gemini_api_key' => 'secret-gemini-key',
        ]);

        $model = AiModel::where('provider', 'gemini')->where('model_id', 'gemini-2.5-pro')->firstOrFail();

        // Unverified model cannot be activated
        $this->actingAs($admin)->post(route('admin.ai-settings.models.activate', $model), [
            'confirm_activation' => '1',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertFalse($model->fresh()->is_active);

        // Run mocked health check -> marks verified & healthy, does NOT auto-activate
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'OK']]]]],
            ], 200),
        ]);

        $this->actingAs($admin)->post(route('admin.ai-settings.models.test', $model))
            ->assertRedirect()
            ->assertSessionHas('status');

        $model->refresh();
        $this->assertSame(AiModel::VERIFICATION_VERIFIED, $model->verification_status);
        $this->assertSame(AiModel::HEALTH_HEALTHY, $model->health_status);
        $this->assertFalse($model->is_active);

        // Explicit activation with confirmation succeeds
        $this->actingAs($admin)->post(route('admin.ai-settings.models.activate', $model), [
            'confirm_activation' => '1',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertTrue($model->fresh()->is_active);
    }

    public function test_primary_failure_fails_over_to_secondary_and_both_failing_uses_template_fallback(): void
    {
        AiProviderSetting::create([
            'primary_provider' => 'gemini',
            'secondary_provider' => 'openai',
            'fallback_enabled' => true,
            'gemini_enabled' => true,
            'openai_enabled' => true,
            'gemini_api_key' => 'secret-gemini',
            'openai_api_key' => 'secret-openai',
        ]);

        $bothShouldFail = false;

        Http::fake(function ($req) use (&$bothShouldFail) {
            if ($bothShouldFail) {
                return Http::response(['error' => ['message' => 'Service unavailable']], 503);
            }

            if (str_contains($req->url(), 'generativelanguage.googleapis.com')) {
                return Http::response(['error' => ['message' => 'Rate limited']], 429);
            }

            return Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'suggestions' => [
                                ['style' => 'Natural', 'text' => 'Great experience with GSM Digital Solution!'],
                                ['style' => 'Simple', 'text' => 'Very helpful service.'],
                                ['style' => 'Detailed', 'text' => 'Clear communication and timely delivery.'],
                            ],
                        ]),
                    ],
                ]],
            ], 200);
        });

        $context = new ReviewDraftContext(
            businessName: 'GSM Digital Solution',
            businessCategory: 'Digital Services',
            businessDescription: null,
            selectedTopics: ['Communication'],
            languageCode: 'en',
            languageLabel: 'English',
            tone: 'natural',
            customerNote: null,
        );

        $result = app(ReviewDraftService::class)->generate($context);
        $this->assertFalse($result->usedFallback);
        $this->assertSame('Great experience with GSM Digital Solution!', $result->draft);

        // Operational logs recorded without secrets
        $this->assertSame(1, AiProviderLog::where('provider', 'gemini')->where('success', false)->where('failure_category', 'rate_limited')->count());
        $this->assertSame(1, AiProviderLog::where('provider', 'openai')->where('success', true)->count());

        // Now both fail -> template fallback
        $bothShouldFail = true;

        $fallbackResult = app(ReviewDraftService::class)->generate($context);
        $this->assertTrue($fallbackResult->usedFallback);
        $this->assertNotEmpty($fallbackResult->suggestions);
    }

    public function test_non_recoverable_error_does_not_retry_secondary_provider(): void
    {
        AiProviderSetting::create([
            'primary_provider' => 'gemini',
            'secondary_provider' => 'openai',
            'fallback_enabled' => true,
            'gemini_enabled' => true,
            'openai_enabled' => true,
            'gemini_api_key' => 'secret-gemini',
            'openai_api_key' => 'secret-openai',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Invalid argument']], 400),
            'api.openai.com/*' => Http::response([], 200),
        ]);

        $context = new ReviewDraftContext(
            businessName: 'GSM Digital Solution',
            businessCategory: 'Digital Services',
            businessDescription: null,
            selectedTopics: ['Communication'],
            languageCode: 'en',
            languageLabel: 'English',
            tone: 'natural',
            customerNote: null,
        );

        $result = app(ReviewDraftService::class)->generate($context);
        $this->assertTrue($result->usedFallback);

        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'api.openai.com'));
    }

    public function test_google_reply_ai_service_uses_failover_and_never_auto_publishes(): void
    {
        AiProviderSetting::create([
            'primary_provider' => 'gemini',
            'secondary_provider' => 'openai',
            'fallback_enabled' => true,
            'gemini_enabled' => true,
            'openai_enabled' => true,
            'gemini_api_key' => 'secret-gemini',
            'openai_api_key' => 'secret-openai',
        ]);

        $owner = User::factory()->create();
        $business = Business::create([
            'owner_id' => $owner->id,
            'name' => 'GSM Digital Solution',
            'slug' => 'gsm-digital-' . uniqid(),
            'category' => 'Digital Services',
            'google_review_url' => 'https://g.page/r/example/review',
        ]);

        $review = new GoogleReview([
            'business_id' => $business->id,
            'google_review_id' => 'rev_1',
            'star_rating' => 5,
            'comment' => 'Wonderful support!',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([], 503),
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'suggestions' => [
                                ['style' => 'Professional Option 1', 'text' => 'Thank you for your wonderful feedback!'],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $replyResult = app(GoogleReviewReplyAiService::class)->generateSuggestions($business, $review, 'English', 'Professional');
        $this->assertSame('ai', $replyResult['source_type']);
        $this->assertSame('openai', $replyResult['provider']);
        $this->assertFalse($replyResult['used_fallback']);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'mybusiness.googleapis.com'));
    }

    public function test_primary_fallback_only_skips_secondary_and_external_providers(): void
    {
        AiProviderSetting::create([
            'primary_provider' => AiProviderSetting::PROVIDER_FALLBACK,
            'secondary_provider' => AiProviderSetting::PROVIDER_GEMINI,
            'fallback_enabled' => true,
            'gemini_enabled' => true,
            'openai_enabled' => true,
            'gemini_api_key' => 'secret-gemini',
            'openai_api_key' => 'secret-openai',
        ]);

        Http::fake();

        $config = app(AiConfigurationService::class);
        $this->assertSame([], $config->providerAttemptOrder());

        $context = new ReviewDraftContext(
            businessName: 'GSM Digital Solution',
            businessCategory: 'Digital Services',
            businessDescription: null,
            selectedTopics: ['Communication'],
            customerNote: null,
            languageCode: 'en',
            languageLabel: 'English',
            tone: 'natural',
        );

        $draftResult = app(ReviewDraftService::class)->generate($context);
        $this->assertNotEmpty($draftResult->suggestions);
        $this->assertFalse($draftResult->usedFallback);

        $owner = User::factory()->create();
        $business = Business::create([
            'owner_id' => $owner->id,
            'name' => 'GSM Digital Solution',
            'slug' => 'gsm-digital-' . uniqid(),
            'category' => 'Digital Services',
            'google_review_url' => 'https://g.page/r/example/review',
        ]);
        $review = new GoogleReview([
            'business_id' => $business->id,
            'google_review_id' => 'rev_fallback_1',
            'star_rating' => 5,
            'comment' => 'Great work!',
        ]);

        $replyResult = app(GoogleReviewReplyAiService::class)->generateSuggestions($business, $review, 'English', 'Professional');
        $this->assertSame('template', $replyResult['source_type']);
        $this->assertSame('template', $replyResult['provider']);
        $this->assertTrue($replyResult['used_fallback']);

        Http::assertNothingSent();
    }

    public function test_disabled_provider_is_skipped_and_both_disabled_uses_template_fallback(): void
    {
        $setting = AiProviderSetting::create([
            'primary_provider' => AiProviderSetting::PROVIDER_GEMINI,
            'secondary_provider' => AiProviderSetting::PROVIDER_OPENAI,
            'fallback_enabled' => true,
            'gemini_enabled' => false,
            'openai_enabled' => true,
            'gemini_api_key' => 'secret-gemini',
            'openai_api_key' => 'secret-openai',
        ]);

        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'suggestions' => [
                                ['style' => 'Natural', 'text' => 'OpenAI handled this cleanly.'],
                                ['style' => 'Simple', 'text' => 'Smooth experience.'],
                                ['style' => 'Detailed', 'text' => 'Very helpful support team.'],
                            ],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $context = new ReviewDraftContext(
            businessName: 'GSM Digital Solution',
            businessCategory: 'Digital Services',
            businessDescription: null,
            selectedTopics: ['Communication'],
            customerNote: null,
            languageCode: 'en',
            languageLabel: 'English',
            tone: 'natural',
        );

        $result = app(ReviewDraftService::class)->generate($context);
        $this->assertFalse($result->usedFallback);
        $this->assertSame('OpenAI handled this cleanly.', $result->draft);

        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'generativelanguage.googleapis.com'));
        $this->assertSame(0, AiProviderLog::where('provider', 'gemini')->count());
        $this->assertSame(1, AiProviderLog::where('provider', 'openai')->where('success', true)->count());

        // Disable both providers -> template fallback without HTTP calls
        $setting->update(['openai_enabled' => false]);
        $this->assertSame([], app(AiConfigurationService::class)->providerAttemptOrder());

        $fallbackResult = app(ReviewDraftService::class)->generate($context);
        $this->assertNotEmpty($fallbackResult->suggestions);
    }

    public function test_explicit_deprecated_health_check_marks_model_deprecated_unlike_auth_or_quota_errors(): void
    {
        $admin = $this->createSuperAdmin();
        app(AiConfigurationService::class)->ensureCatalogSeeded();

        AiProviderSetting::create([
            'primary_provider' => 'gemini',
            'gemini_enabled' => true,
            'openai_enabled' => true,
            'gemini_api_key' => 'secret-gemini',
            'openai_api_key' => 'secret-openai',
        ]);

        $deprecatedModel = AiModel::where('provider', 'gemini')->where('model_id', 'gemini-2.0-flash')->firstOrFail();
        $openAiModel = AiModel::where('provider', 'openai')->where('model_id', 'gpt-4o-mini')->firstOrFail();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Model gemini-2.0-flash is deprecated and no longer supported.'],
            ], 404),
            'api.openai.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'Incorrect API key provided']], 401)
                ->push(['error' => ['message' => 'You exceeded your current quota']], 429),
        ]);

        // Explicit deprecation message -> marked deprecated
        $this->actingAs($admin)->post(route('admin.ai-settings.models.test', $deprecatedModel))
            ->assertRedirect()
            ->assertSessionHas('error');

        $deprecatedModel->refresh();
        $this->assertSame(AiModel::VERIFICATION_DEPRECATED, $deprecatedModel->verification_status);
        $this->assertSame(AiModel::HEALTH_UNAVAILABLE, $deprecatedModel->health_status);
        $this->assertSame('model_unavailable', $deprecatedModel->last_error_category);
        $this->assertFalse($deprecatedModel->canBeActivated());

        // Ordinary auth error -> failed, NOT deprecated
        $this->actingAs($admin)->post(route('admin.ai-settings.models.test', $openAiModel))
            ->assertRedirect()
            ->assertSessionHas('error');

        $openAiModel->refresh();
        $this->assertSame(AiModel::VERIFICATION_FAILED, $openAiModel->verification_status);
        $this->assertSame('auth_error', $openAiModel->last_error_category);
        $this->assertFalse($openAiModel->canBeActivated());

        // Quota error -> failed/degraded, NOT deprecated
        $this->actingAs($admin)->post(route('admin.ai-settings.models.test', $openAiModel))
            ->assertRedirect()
            ->assertSessionHas('error');

        $openAiModel->refresh();
        $this->assertSame(AiModel::VERIFICATION_FAILED, $openAiModel->verification_status);
        $this->assertSame(AiModel::HEALTH_DEGRADED, $openAiModel->health_status);
        $this->assertSame('quota_exceeded', $openAiModel->last_error_category);
        $this->assertFalse($openAiModel->canBeActivated());
    }

    public function test_admin_model_store_deactivate_and_prune_logs_endpoints_and_authorization(): void
    {
        $customer = User::factory()->create();
        $admin = $this->createSuperAdmin();

        // 1. storeModel()
        $this->actingAs($customer)->post(route('admin.ai-settings.models.store'), [
            'provider' => 'gemini',
            'model_id' => 'gemini-2.5-flash-lite',
            'display_name' => 'Gemini 2.5 Flash Lite',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('admin.ai-settings.models.store'), [
            'provider' => 'gemini',
            'model_id' => 'gemini-2.5-flash-lite',
            'display_name' => 'Gemini 2.5 Flash Lite',
        ])->assertRedirect(route('admin.ai-settings.index'))->assertSessionHas('status');

        $createdModel = AiModel::where('provider', 'gemini')->where('model_id', 'gemini-2.5-flash-lite')->firstOrFail();
        $this->assertSame(AiModel::VERIFICATION_UNTESTED, $createdModel->verification_status);
        $this->assertFalse($createdModel->is_active);

        // Duplicate model rejected
        $this->actingAs($admin)->post(route('admin.ai-settings.models.store'), [
            'provider' => 'gemini',
            'model_id' => 'gemini-2.5-flash-lite',
            'display_name' => 'Duplicate',
        ])->assertRedirect()->assertSessionHas('error');

        // Invalid model_id rejected by validation
        $this->actingAs($admin)->post(route('admin.ai-settings.models.store'), [
            'provider' => 'gemini',
            'model_id' => 'invalid model with spaces!',
            'display_name' => 'Invalid',
        ])->assertSessionHasErrors('model_id');

        // 2. deactivateModel()
        $createdModel->update([
            'verification_status' => AiModel::VERIFICATION_VERIFIED,
            'is_active' => true,
        ]);

        $this->actingAs($customer)->post(route('admin.ai-settings.models.deactivate', $createdModel))
            ->assertForbidden();

        $this->actingAs($admin)->post(route('admin.ai-settings.models.deactivate', $createdModel))
            ->assertRedirect(route('admin.ai-settings.index'))
            ->assertSessionHas('status');

        $createdModel->refresh();
        $this->assertFalse($createdModel->is_active);
        $this->assertDatabaseHas('ai_models', ['id' => $createdModel->id]);

        // 3. pruneLogs()
        $oldLog = AiProviderLog::create([
            'provider' => 'gemini',
            'model_id' => 'gemini-2.5-flash',
            'operation_type' => 'review_draft',
            'success' => true,
            'created_at' => now()->subDays(35),
        ]);
        $recentLog = AiProviderLog::create([
            'provider' => 'openai',
            'model_id' => 'gpt-4o-mini',
            'operation_type' => 'google_reply',
            'success' => true,
            'created_at' => now()->subDay(),
        ]);

        $this->actingAs($customer)->post(route('admin.ai-settings.logs.prune'))
            ->assertForbidden();

        $this->actingAs($admin)->post(route('admin.ai-settings.logs.prune'))
            ->assertRedirect(route('admin.ai-settings.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('ai_provider_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('ai_provider_logs', ['id' => $recentLog->id]);
    }
}
