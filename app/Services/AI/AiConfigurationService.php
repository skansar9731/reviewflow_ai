<?php

namespace App\Services\AI;

use App\Models\AiModel;
use App\Models\AiProviderLog;
use App\Models\AiProviderSetting;
use Throwable;

class AiConfigurationService
{
    public function ensureCatalogSeeded(): void
    {
        $defaults = [
            [
                'provider' => AiProviderSetting::PROVIDER_GEMINI,
                'model_id' => 'gemini-2.5-flash',
                'display_name' => 'Gemini 2.5 Flash',
                'notes' => 'Default low-latency Gemini model.',
            ],
            [
                'provider' => AiProviderSetting::PROVIDER_GEMINI,
                'model_id' => 'gemini-2.5-pro',
                'display_name' => 'Gemini 2.5 Pro',
                'notes' => 'Higher-reasoning Gemini model.',
            ],
            [
                'provider' => AiProviderSetting::PROVIDER_GEMINI,
                'model_id' => 'gemini-2.0-flash',
                'display_name' => 'Gemini 2.0 Flash (Legacy)',
                'notes' => 'Legacy generation model; verify availability before use.',
            ],
            [
                'provider' => AiProviderSetting::PROVIDER_OPENAI,
                'model_id' => 'gpt-4o-mini',
                'display_name' => 'GPT-4o Mini',
                'notes' => 'Default cost-efficient OpenAI model.',
            ],
            [
                'provider' => AiProviderSetting::PROVIDER_OPENAI,
                'model_id' => 'gpt-4o',
                'display_name' => 'GPT-4o',
                'notes' => 'Flagship multimodal OpenAI model.',
            ],
            [
                'provider' => AiProviderSetting::PROVIDER_OPENAI,
                'model_id' => 'gpt-4.1-mini',
                'display_name' => 'GPT-4.1 Mini',
                'notes' => 'Fast OpenAI 4.1 series model.',
            ],
        ];

        foreach ($defaults as $item) {
            AiModel::query()->firstOrCreate(
                ['provider' => $item['provider'], 'model_id' => $item['model_id']],
                [
                    'display_name' => $item['display_name'],
                    'is_active' => false,
                    'is_enabled' => true,
                    'verification_status' => AiModel::VERIFICATION_UNTESTED,
                    'health_status' => AiModel::HEALTH_UNKNOWN,
                    'notes' => $item['notes'],
                ]
            );
        }
    }

    public function getSettings(): ?AiProviderSetting
    {
        try {
            return AiProviderSetting::query()->first();
        } catch (Throwable) {
            return null;
        }
    }

    public function primaryProvider(): string
    {
        $setting = $this->getSettings();
        if ($setting && in_array($setting->primary_provider, AiProviderSetting::PROVIDERS, true)) {
            return $setting->primary_provider;
        }

        return (string) config('reviewflow.ai.driver', AiProviderSetting::PROVIDER_FALLBACK);
    }

    public function secondaryProvider(): ?string
    {
        $setting = $this->getSettings();
        if (! $setting) {
            return null;
        }

        $secondary = $setting->secondary_provider;
        if (
            ! is_string($secondary)
            || ! in_array($secondary, [AiProviderSetting::PROVIDER_GEMINI, AiProviderSetting::PROVIDER_OPENAI], true)
            || $secondary === $this->primaryProvider()
        ) {
            return null;
        }

        return $secondary;
    }

    public function isFallbackEnabled(): bool
    {
        $setting = $this->getSettings();

        return $setting ? (bool) $setting->fallback_enabled : true;
    }

    public function isProviderEnabled(string $provider): bool
    {
        if ($provider === AiProviderSetting::PROVIDER_FALLBACK) {
            return $this->isFallbackEnabled();
        }

        $setting = $this->getSettings();
        if (! $setting) {
            return true;
        }

        return match ($provider) {
            AiProviderSetting::PROVIDER_GEMINI => (bool) $setting->gemini_enabled,
            AiProviderSetting::PROVIDER_OPENAI => (bool) $setting->openai_enabled,
            default => false,
        };
    }

    public function apiKey(string $provider): ?string
    {
        $setting = $this->getSettings();

        $dbKey = match ($provider) {
            AiProviderSetting::PROVIDER_GEMINI => $setting?->gemini_api_key,
            AiProviderSetting::PROVIDER_OPENAI => $setting?->openai_api_key,
            default => null,
        };

        if (is_string($dbKey) && trim($dbKey) !== '') {
            return trim($dbKey);
        }

        $envKey = config("reviewflow.ai.{$provider}.api_key");

        return is_string($envKey) && trim($envKey) !== '' ? trim($envKey) : null;
    }

    public function modelId(string $provider): string
    {
        try {
            $active = AiModel::query()
                ->where('provider', $provider)
                ->where('is_active', true)
                ->where('is_enabled', true)
                ->first();

            if ($active) {
                return $active->model_id;
            }
        } catch (Throwable) {
            // Fall back to config if table is not yet migrated.
        }

        $default = $provider === AiProviderSetting::PROVIDER_GEMINI ? 'gemini-2.5-flash' : 'gpt-4o-mini';

        return (string) config("reviewflow.ai.{$provider}.model", $default);
    }

    public function openaiBaseUrl(): string
    {
        $setting = $this->getSettings();
        if ($setting && is_string($setting->openai_base_url) && trim($setting->openai_base_url) !== '') {
            return rtrim(trim($setting->openai_base_url), '/');
        }

        return rtrim((string) config('reviewflow.ai.openai.base_url', 'https://api.openai.com/v1'), '/');
    }

    public function timeout(): int
    {
        $setting = $this->getSettings();
        if ($setting && $setting->request_timeout > 0) {
            return (int) $setting->request_timeout;
        }

        return max(3, (int) config('reviewflow.ai.timeout', 12));
    }

    /**
     * Ordered list of AI providers to attempt before template fallback.
     *
     * @return list<string>
     */
    public function providerAttemptOrder(): array
    {
        $order = [];
        $primary = $this->primaryProvider();

        if ($primary === AiProviderSetting::PROVIDER_FALLBACK) {
            return [];
        }

        if ($this->isProviderEnabled($primary)) {
            $order[] = $primary;
        }

        $secondary = $this->secondaryProvider();
        if (
            $secondary !== null
            && $this->isProviderEnabled($secondary)
            && ! in_array($secondary, $order, true)
        ) {
            $order[] = $secondary;
        }

        return $order;
    }

    public function maskedKey(?string $key): string
    {
        if (! is_string($key) || trim($key) === '') {
            return 'Not configured';
        }

        $trimmed = trim($key);
        if (strlen($trimmed) <= 4) {
            return '••••';
        }

        return '••••••••' . substr($trimmed, -4);
    }

    public function recordLog(
        string $provider,
        ?string $modelId,
        string $operationType,
        bool $success,
        ?string $failureCategory = null,
        ?int $durationMs = null,
    ): void {
        try {
            AiProviderLog::query()->create([
                'provider' => $provider,
                'model_id' => $modelId,
                'operation_type' => $operationType,
                'success' => $success,
                'failure_category' => $failureCategory,
                'duration_ms' => $durationMs,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Operational logging must never break primary workflows.
        }
    }
}
