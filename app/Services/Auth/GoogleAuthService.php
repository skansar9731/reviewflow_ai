<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleAuthService
{
    public function isConfigured(): bool
    {
        if (! (bool) config('services.google_auth.enabled', false)) {
            return false;
        }

        return filled(config('services.google_auth.client_id'))
            && filled(config('services.google_auth.client_secret'));
    }

    public function redirectUri(): string
    {
        $configured = config('services.google_auth.redirect_uri');

        return is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : route('auth.google.callback');
    }

    /**
     * @return array{url: string, state: string}
     */
    public function createAuthorizationRequest(): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google login is not configured.');
        }

        $state = Str::random(40);

        $query = http_build_query([
            'client_id' => (string) config('services.google_auth.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return [
            'url' => 'https://accounts.google.com/o/oauth2/v2/auth?' . $query,
            'state' => $state,
        ];
    }

    /**
     * @return array{sub: string, email: string, email_verified: bool, name: string}
     */
    public function exchangeCodeAndGetUserInfo(string $code): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google login is not configured.');
        }

        $tokenResponse = Http::asForm()
            ->timeout(15)
            ->acceptJson()
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => (string) config('services.google_auth.client_id'),
                'client_secret' => (string) config('services.google_auth.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenResponse->successful() || ! filled($tokenResponse->json('access_token'))) {
            throw new RuntimeException('Unable to complete Google sign-in token exchange.');
        }

        $accessToken = (string) $tokenResponse->json('access_token');

        $userResponse = Http::withToken($accessToken)
            ->timeout(15)
            ->acceptJson()
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        if (! $userResponse->successful()) {
            throw new RuntimeException('Unable to retrieve Google account profile.');
        }

        $sub = trim((string) $userResponse->json('sub', ''));
        $email = strtolower(trim((string) $userResponse->json('email', '')));
        $emailVerified = (bool) $userResponse->json('email_verified', false);
        $name = trim((string) $userResponse->json('name', ''));

        if ($sub === '' || $email === '') {
            throw new RuntimeException('Google account did not return a valid identity.');
        }

        return [
            'sub' => $sub,
            'email' => $email,
            'email_verified' => $emailVerified,
            'name' => $name !== '' ? $name : (strstr($email, '@', true) ?: 'User'),
        ];
    }
}
