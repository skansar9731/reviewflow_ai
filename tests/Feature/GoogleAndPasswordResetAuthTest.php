<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class GoogleAndPasswordResetAuthTest extends TestCase
{
    use RefreshDatabase;

    private function enableGoogleAuth(): void
    {
        config([
            'services.google_auth.enabled' => true,
            'services.google_auth.client_id' => 'test-google-client-id',
            'services.google_auth.client_secret' => 'test-google-client-secret',
            'services.google_auth.redirect_uri' => 'http://localhost/auth/google/callback',
        ]);
    }

    public function test_login_page_shows_continue_with_google_and_forgot_password_links(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Continue with Google')
            ->assertSee(route('auth.google.redirect'))
            ->assertSee(route('password.request'));
    }

    public function test_google_oauth_redirect_sets_state_and_handles_unconfigured_gracefully(): void
    {
        config(['services.google_auth.enabled' => false]);
        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->enableGoogleAuth();
        $response = $this->get(route('auth.google.redirect'));
        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $response->headers->get('Location'));
        $this->assertNotEmpty(session('google_auth_state'));
    }

    public function test_google_oauth_callback_creates_new_user_and_logs_in(): void
    {
        $this->enableGoogleAuth();

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-1001',
                'email' => 'newcustomer@example.com',
                'email_verified' => true,
                'name' => 'New Customer',
            ], 200),
        ]);

        $response = $this->withSession(['google_auth_state' => 'valid-state-123'])
            ->get(route('auth.google.callback', ['state' => 'valid-state-123', 'code' => 'auth-code-1']));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'newcustomer@example.com')->firstOrFail();
        $this->assertSame('google-sub-1001', $user->google_id);
        $this->assertFalse($user->isSuperAdmin());
    }

    public function test_google_oauth_handles_cancelled_or_invalid_state_gracefully(): void
    {
        $this->enableGoogleAuth();

        $this->withSession(['google_auth_state' => 'state-1'])
            ->get(route('auth.google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();

        $this->withSession(['google_auth_state' => 'expected-state'])
            ->get(route('auth.google.callback', ['state' => 'wrong-state', 'code' => 'abc']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_google_oauth_matches_existing_user_without_duplicates_and_preserves_business_ownership(): void
    {
        $this->enableGoogleAuth();

        $existing = User::factory()->create([
            'email' => 'owner@example.com',
            'name' => 'Existing Owner',
        ]);
        $business = Business::create([
            'owner_id' => $existing->id,
            'name' => 'Owner Biz',
            'slug' => 'owner-biz-' . uniqid(),
            'category' => 'Professional Services',
            'google_review_url' => 'https://g.page/r/example/review',
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-sub-existing',
                'email' => 'owner@example.com',
                'email_verified' => true,
                'name' => 'Google Name',
            ], 200),
        ]);

        $this->withSession(['google_auth_state' => 'state-xyz'])
            ->get(route('auth.google.callback', ['state' => 'state-xyz', 'code' => 'code-xyz']))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::where('email', 'owner@example.com')->count());
        $this->assertSame('google-sub-existing', $existing->fresh()->google_id);
        $this->assertTrue($business->fresh()->hasMember($existing));
    }

    public function test_google_oauth_rejects_unverified_email_and_blocks_super_admin_auto_provisioning(): void
    {
        $this->enableGoogleAuth();

        $existing = User::factory()->create(['email' => 'unverified-target@example.com']);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::sequence()
                ->push([
                    'sub' => 'google-sub-unverified',
                    'email' => 'unverified-target@example.com',
                    'email_verified' => false,
                    'name' => 'Unverified',
                ], 200)
                ->push([
                    'sub' => 'google-sub-admin',
                    'email' => 'boss@gsmdigitalsolutions.com',
                    'email_verified' => true,
                    'name' => 'Admin Attempt',
                ], 200),
        ]);

        // Unverified email rejected
        $this->withSession(['google_auth_state' => 's1'])
            ->get(route('auth.google.callback', ['state' => 's1', 'code' => 'c1']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertNull($existing->fresh()->google_id);

        // Super admin auto-provisioning blocked
        config(['reviewflow.super_admin_emails' => ['boss@gsmdigitalsolutions.com']]);

        $this->withSession(['google_auth_state' => 's2'])
            ->get(route('auth.google.callback', ['state' => 's2', 'code' => 'c2']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
        $this->assertNull(User::where('email', 'boss@gsmdigitalsolutions.com')->first());
    }

    public function test_forgot_password_sends_reset_notification_and_never_enumerates_unknown_emails(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'resetuser@example.com']);

        // Registered email -> generic status + notification sent
        $this->post(route('password.email'), ['email' => 'resetuser@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email address, we have sent a password reset link.');

        Notification::assertSentTo($user, ResetPassword::class);

        // Unknown email -> identical generic status, no error leak
        $this->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an account exists for that email address, we have sent a password reset link.')
            ->assertSessionHasNoErrors();
    }

    public function test_password_reset_flow_updates_password_and_rejects_invalid_expired_or_reused_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'customer-reset@example.com',
            'password' => Hash::make('OldPassword123!'),
        ]);

        $token = Password::broker()->createToken($user);

        // Invalid token rejected
        $this->post(route('password.store'), [
            'token' => 'invalid-token',
            'email' => 'customer-reset@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('email');

        // Valid token resets password
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'customer-reset@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        // Old password rejected, new password accepted
        $this->post(route('login'), [
            'email' => 'customer-reset@example.com',
            'password' => 'OldPassword123!',
        ])->assertSessionHasErrors('email');

        $this->post(route('login'), [
            'email' => 'customer-reset@example.com',
            'password' => 'NewPassword123!',
        ])->assertRedirect(route('dashboard'));
        $this->post(route('logout'));

        // Reused token rejected
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => 'customer-reset@example.com',
            'password' => 'AnotherPassword123!',
            'password_confirmation' => 'AnotherPassword123!',
        ])->assertSessionHasErrors('email');

        // Expired token rejected
        $freshToken = Password::broker()->createToken($user);
        DB::table('password_reset_tokens')
            ->where('email', 'customer-reset@example.com')
            ->update(['created_at' => now()->subMinutes(120)]);

        $this->post(route('password.store'), [
            'token' => $freshToken,
            'email' => 'customer-reset@example.com',
            'password' => 'AnotherPassword123!',
            'password_confirmation' => 'AnotherPassword123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_forgot_password_requests_are_throttled(): void
    {
        Notification::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('password.email'), ['email' => "user{$i}@example.com"])
                ->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'user7@example.com'])
            ->assertStatus(429);
    }
}
