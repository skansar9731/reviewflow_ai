<?php

namespace App\Services\Google;

use App\Models\Business;
use App\Models\GoogleBusinessConnection;
use App\Models\GoogleBusinessLocation;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleBusinessProfileService
{
    public const OAUTH_AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    public const OAUTH_REVOKE_URL = 'https://oauth2.googleapis.com/revoke';
    public const USERINFO_URL = 'https://www.googleapis.com/oauth2/v2/userinfo';
    public const ACCOUNTS_URL = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts';
    public const LOCATIONS_BASE_URL = 'https://mybusinessbusinessinformation.googleapis.com/v1';

    public const REQUIRED_SCOPE = 'https://www.googleapis.com/auth/business.manage';

    public function isConfigured(): bool
    {
        return (bool) config('services.google_business.enabled', false)
            && trim((string) config('services.google_business.client_id', '')) !== ''
            && trim((string) config('services.google_business.client_secret', '')) !== '';
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('services.google_business.redirect_uri', ''));

        return $configured !== '' ? $configured : route('google-reviews.callback');
    }

    /**
     * @return array{url: string, state: string}
     */
    public function createAuthorizationRequest(Business $business, User $user): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google Business Profile integration is not configured yet.');
        }

        $state = Str::random(40);

        $query = http_build_query([
            'client_id' => trim((string) config('services.google_business.client_id')),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => self::REQUIRED_SCOPE . ' https://www.googleapis.com/auth/userinfo.email',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);

        return [
            'url' => self::OAUTH_AUTH_URL . '?' . $query,
            'state' => $state,
        ];
    }

    /**
     * Exchange OAuth authorization code for encrypted connection tokens.
     */
    public function handleCallback(Business $business, User $user, string $code): GoogleBusinessConnection
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Google Business Profile integration is not configured.');
        }

        $tokenResponse = Http::asForm()
            ->timeout(15)
            ->post(self::OAUTH_TOKEN_URL, [
                'code' => $code,
                'client_id' => trim((string) config('services.google_business.client_id')),
                'client_secret' => trim((string) config('services.google_business.client_secret')),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenResponse->successful() || ! is_string($tokenResponse->json('access_token'))) {
            throw new RuntimeException('Unable to complete Google authorization. Please try connecting again.');
        }

        $accessToken = (string) $tokenResponse->json('access_token');
        $refreshToken = $tokenResponse->json('refresh_token');
        $expiresIn = (int) ($tokenResponse->json('expires_in') ?? 3600);
        $grantedScopes = $tokenResponse->json('scope');

        $googleEmail = null;
        try {
            $userInfo = Http::withToken($accessToken)->timeout(10)->get(self::USERINFO_URL);
            if ($userInfo->successful()) {
                $googleEmail = $userInfo->json('email');
            }
        } catch (\Throwable) {
            // Non-critical profile email lookup
        }

        $existing = GoogleBusinessConnection::where('business_id', $business->getKey())->first();

        $connection = GoogleBusinessConnection::updateOrCreate(
            ['business_id' => $business->getKey()],
            [
                'user_id' => $user->getKey(),
                'google_email' => $googleEmail ?? $existing?->google_email,
                'access_token' => $accessToken,
                'refresh_token' => is_string($refreshToken) && $refreshToken !== ''
                    ? $refreshToken
                    : $existing?->refresh_token,
                'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
                'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
                'granted_scopes' => is_string($grantedScopes) && trim($grantedScopes) !== ''
                    ? trim($grantedScopes)
                    : $existing?->granted_scopes,
                'last_error' => null,
            ]
        );

        $this->fetchAccountsAndLocations($connection);

        return $connection->fresh('locations');
    }

    public function getValidAccessToken(GoogleBusinessConnection $connection): string
    {
        if ($connection->connection_status === GoogleBusinessConnection::STATUS_DISCONNECTED
            || $connection->connection_status === GoogleBusinessConnection::STATUS_REVOKED) {
            throw new RuntimeException('Google Business Profile authorization has expired or been disconnected. Please reconnect.');
        }

        if (! empty($connection->access_token) && ! $connection->isTokenExpired()) {
            return (string) $connection->access_token;
        }

        return $this->refreshAccessToken($connection);
    }

    public function refreshAccessToken(GoogleBusinessConnection $connection): string
    {
        $refreshToken = (string) ($connection->refresh_token ?? '');
        if ($refreshToken === '') {
            $connection->update([
                'connection_status' => GoogleBusinessConnection::STATUS_EXPIRED,
                'last_error' => 'Authorization expired and no refresh token is available. Please reconnect.',
            ]);

            throw new RuntimeException('Google authorization expired. Please reconnect your Google Business Profile.');
        }

        $response = Http::asForm()
            ->timeout(15)
            ->post(self::OAUTH_TOKEN_URL, [
                'client_id' => trim((string) config('services.google_business.client_id')),
                'client_secret' => trim((string) config('services.google_business.client_secret')),
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            $errorCode = (string) ($response->json('error') ?? '');
            $status = $errorCode === 'invalid_grant'
                ? GoogleBusinessConnection::STATUS_REVOKED
                : GoogleBusinessConnection::STATUS_EXPIRED;

            $connection->update([
                'connection_status' => $status,
                'last_error' => 'Google authorization expired or was revoked. Please reconnect your account.',
            ]);

            throw new RuntimeException('Google authorization expired or was revoked. Please reconnect your account.');
        }

        $newToken = (string) $response->json('access_token');
        $expiresIn = (int) ($response->json('expires_in') ?? 3600);

        $connection->update([
            'access_token' => $newToken,
            'token_expires_at' => now()->addSeconds(max(60, $expiresIn)),
            'connection_status' => GoogleBusinessConnection::STATUS_CONNECTED,
            'last_error' => null,
        ]);

        return $newToken;
    }

    /**
     * Fetch authorized Google Business Profile accounts and locations.
     *
     * @return list<GoogleBusinessLocation>
     */
    public function fetchAccountsAndLocations(GoogleBusinessConnection $connection): array
    {
        $accessToken = $this->getValidAccessToken($connection);

        $accountsResp = Http::withToken($accessToken)
            ->timeout(15)
            ->get(self::ACCOUNTS_URL);

        if ($accountsResp->status() === 401 || $accountsResp->status() === 403) {
            $connection->update([
                'connection_status' => GoogleBusinessConnection::STATUS_ERROR,
                'last_error' => 'Google Business Profile API access is missing or permission was denied.',
            ]);

            throw new RuntimeException('Google Business Profile API access is unavailable or permission was denied.');
        }

        if ($accountsResp->status() === 429) {
            throw new RuntimeException('Google API quota exceeded. Please try again in a few minutes.');
        }

        if (! $accountsResp->successful()) {
            throw new RuntimeException('Unable to retrieve Google Business Profile accounts right now.');
        }

        $accounts = $accountsResp->json('accounts');
        if (! is_array($accounts) || $accounts === []) {
            $connection->update([
                'last_error' => 'No Google Business Profile accounts were found for this Google user.',
            ]);

            return [];
        }

        $firstAccount = $accounts[0];
        $connection->update([
            'google_account_id' => $firstAccount['name'] ?? null,
            'google_account_name' => $firstAccount['accountName'] ?? ($firstAccount['name'] ?? null),
            'last_error' => null,
        ]);

        $savedLocations = [];

        foreach ($accounts as $account) {
            $accountName = (string) ($account['name'] ?? '');
            if ($accountName === '') {
                continue;
            }

            $locResp = Http::withToken($accessToken)
                ->timeout(15)
                ->get(self::LOCATIONS_BASE_URL . '/' . ltrim($accountName, '/') . '/locations', [
                    'readMask' => 'name,title,storeCode',
                    'pageSize' => 100,
                ]);

            if (! $locResp->successful()) {
                continue;
            }

            $locations = $locResp->json('locations');
            if (! is_array($locations)) {
                continue;
            }

            foreach ($locations as $loc) {
                $locName = (string) ($loc['name'] ?? '');
                if ($locName === '') {
                    continue;
                }

                $savedLocations[] = GoogleBusinessLocation::updateOrCreate(
                    [
                        'business_id' => $connection->business_id,
                        'google_location_name' => $locName,
                    ],
                    [
                        'google_business_connection_id' => $connection->getKey(),
                        'google_account_name' => $accountName,
                        'location_title' => (string) ($loc['title'] ?? $locName),
                        'store_code' => $loc['storeCode'] ?? null,
                    ]
                );
            }
        }

        // Auto-select if only one location is found and none is currently selected.
        $hasSelected = GoogleBusinessLocation::query()
            ->where('business_id', $connection->business_id)
            ->where('is_selected', true)
            ->exists();

        if (! $hasSelected && count($savedLocations) === 1) {
            $savedLocations[0]->update(['is_selected' => true]);
        }

        return $savedLocations;
    }

    public function disconnect(GoogleBusinessConnection $connection): void
    {
        $token = (string) ($connection->refresh_token ?: $connection->access_token ?: '');
        if ($token !== '') {
            try {
                Http::asForm()->timeout(8)->post(self::OAUTH_REVOKE_URL, ['token' => $token]);
            } catch (\Throwable) {
                // Best-effort remote revoke
            }
        }

        $connection->update([
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'connection_status' => GoogleBusinessConnection::STATUS_DISCONNECTED,
            'last_error' => null,
        ]);
    }
}
