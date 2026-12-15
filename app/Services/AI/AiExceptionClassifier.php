<?php

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use InvalidArgumentException;
use Throwable;

class AiExceptionClassifier
{
    public const CAT_AUTH = 'auth_error';
    public const CAT_QUOTA = 'quota_exceeded';
    public const CAT_RATE_LIMIT = 'rate_limited';
    public const CAT_MODEL_UNAVAILABLE = 'model_unavailable';
    public const CAT_NETWORK = 'network_error';
    public const CAT_INVALID_INPUT = 'invalid_input';
    public const CAT_UNKNOWN = 'unknown';

    /**
     * @return array{category: string, recoverable: bool, safe_message: string, mark_deprecated: bool}
     */
    public static function classifyHttpFailure(int $status, ?string $providerMessage = null): array
    {
        $msg = strtolower((string) $providerMessage);

        if (in_array($status, [401, 403], true)) {
            return [
                'category' => self::CAT_AUTH,
                'recoverable' => true,
                'safe_message' => "Authentication failed (HTTP {$status}). Verify the server API key.",
                'mark_deprecated' => false,
            ];
        }

        if ($status === 402 || str_contains($msg, 'insufficient_quota') || str_contains($msg, 'quota')) {
            return [
                'category' => self::CAT_QUOTA,
                'recoverable' => true,
                'safe_message' => 'Provider quota or billing limit exceeded.',
                'mark_deprecated' => false,
            ];
        }

        if ($status === 429) {
            return [
                'category' => self::CAT_RATE_LIMIT,
                'recoverable' => true,
                'safe_message' => 'Provider rate limit reached (HTTP 429).',
                'mark_deprecated' => false,
            ];
        }

        $isExplicitDeprecation = str_contains($msg, 'deprecated')
            || str_contains($msg, 'retired')
            || str_contains($msg, 'no longer supported');

        if ($status === 404 || str_contains($msg, 'model_not_found') || str_contains($msg, 'not found for api version') || $isExplicitDeprecation) {
            return [
                'category' => self::CAT_MODEL_UNAVAILABLE,
                'recoverable' => true,
                'safe_message' => $isExplicitDeprecation
                    ? 'Model is reported as deprecated or retired by the provider.'
                    : "Configured model is unavailable (HTTP {$status}).",
                'mark_deprecated' => $isExplicitDeprecation,
            ];
        }

        if ($status === 400) {
            return [
                'category' => self::CAT_INVALID_INPUT,
                'recoverable' => false,
                'safe_message' => 'Provider rejected request parameters (HTTP 400).',
                'mark_deprecated' => false,
            ];
        }

        if ($status >= 500) {
            return [
                'category' => self::CAT_NETWORK,
                'recoverable' => true,
                'safe_message' => "Provider service error (HTTP {$status}).",
                'mark_deprecated' => false,
            ];
        }

        return [
            'category' => self::CAT_UNKNOWN,
            'recoverable' => true,
            'safe_message' => "Provider request failed with HTTP {$status}.",
            'mark_deprecated' => false,
        ];
    }

    /**
     * @return array{category: string, recoverable: bool, safe_message: string}
     */
    public static function classifyThrowable(Throwable $e): array
    {
        if ($e instanceof AiProviderException) {
            return [
                'category' => $e->category,
                'recoverable' => $e->recoverable,
                'safe_message' => $e->getMessage(),
            ];
        }

        if ($e instanceof ConnectionException) {
            return [
                'category' => self::CAT_NETWORK,
                'recoverable' => true,
                'safe_message' => 'Network connection or timeout error communicating with AI provider.',
            ];
        }

        if ($e instanceof InvalidArgumentException) {
            return [
                'category' => self::CAT_INVALID_INPUT,
                'recoverable' => false,
                'safe_message' => 'Invalid input for AI generation.',
            ];
        }

        return [
            'category' => self::CAT_UNKNOWN,
            'recoverable' => true,
            'safe_message' => 'AI provider request could not be completed.',
        ];
    }
}
