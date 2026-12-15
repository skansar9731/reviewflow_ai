<?php

namespace App\Services\AI;

use App\Models\AiModel;
use App\Models\AiProviderSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiHealthCheckService
{
    public function __construct(private readonly AiConfigurationService $config)
    {
    }

    /**
     * Run a minimal controlled health check for the given AiModel.
     * Never automatically activates a model.
     */
    public function testModel(AiModel $model): AiModel
    {
        $start = microtime(true);
        $apiKey = $this->config->apiKey($model->provider);

        if (! $apiKey) {
            return $this->markFailure(
                $model,
                AiExceptionClassifier::CAT_AUTH,
                'API key is not configured for ' . strtoupper($model->provider) . '.',
                $start,
            );
        }

        $timeout = min(15, $this->config->timeout());

        try {
            $response = $model->provider === AiProviderSetting::PROVIDER_GEMINI
                ? $this->pingGemini($apiKey, $model->model_id, $timeout)
                : $this->pingOpenAi($apiKey, $model->model_id, $timeout);
        } catch (ConnectionException) {
            return $this->markFailure(
                $model,
                AiExceptionClassifier::CAT_NETWORK,
                'Connection timed out while contacting provider.',
                $start,
            );
        } catch (Throwable) {
            return $this->markFailure(
                $model,
                AiExceptionClassifier::CAT_UNKNOWN,
                'Health check failed due to an unexpected transport error.',
                $start,
            );
        }

        if (! $response->successful()) {
            $rawErrorMessage = (string) (data_get($response->json(), 'error.message') ?? '');
            $classified = AiExceptionClassifier::classifyHttpFailure($response->status(), $rawErrorMessage);

            return $this->markFailure(
                $model,
                $classified['category'],
                $classified['safe_message'],
                $start,
                $classified['mark_deprecated'],
            );
        }

        $durationMs = (int) round((microtime(true) - $start) * 1000);
        $now = now();

        $model->update([
            'verification_status' => AiModel::VERIFICATION_VERIFIED,
            'health_status' => AiModel::HEALTH_HEALTHY,
            'last_tested_at' => $now,
            'last_success_at' => $now,
            'last_error_category' => null,
            'last_error_message' => null,
        ]);

        $this->config->recordLog(
            $model->provider,
            $model->model_id,
            'health_check',
            true,
            null,
            $durationMs,
        );

        return $model->fresh();
    }

    private function pingGemini(string $apiKey, string $modelId, int $timeout)
    {
        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            urlencode($modelId)
        );

        return Http::timeout($timeout)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($endpoint, [
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['text' => 'Reply with OK.']],
                ]],
                'generationConfig' => [
                    'temperature' => 0,
                    'maxOutputTokens' => 10,
                ],
            ]);
    }

    private function pingOpenAi(string $apiKey, string $modelId, int $timeout)
    {
        return Http::timeout($timeout)
            ->acceptJson()
            ->withToken($apiKey)
            ->post($this->config->openaiBaseUrl() . '/chat/completions', [
                'model' => $modelId,
                'temperature' => 0,
                'max_tokens' => 10,
                'messages' => [
                    ['role' => 'user', 'content' => 'Reply with OK.'],
                ],
            ]);
    }

    private function markFailure(
        AiModel $model,
        string $category,
        string $safeMessage,
        float $start,
        bool $markDeprecated = false,
    ): AiModel {
        $durationMs = (int) round((microtime(true) - $start) * 1000);

        $verificationStatus = $markDeprecated
            ? AiModel::VERIFICATION_DEPRECATED
            : AiModel::VERIFICATION_FAILED;

        $healthStatus = match ($category) {
            AiExceptionClassifier::CAT_RATE_LIMIT, AiExceptionClassifier::CAT_QUOTA => AiModel::HEALTH_DEGRADED,
            default => AiModel::HEALTH_UNAVAILABLE,
        };

        $model->update([
            'verification_status' => $verificationStatus,
            'health_status' => $healthStatus,
            'last_tested_at' => now(),
            'last_error_category' => $category,
            'last_error_message' => mb_substr($safeMessage, 0, 250),
        ]);

        $this->config->recordLog(
            $model->provider,
            $model->model_id,
            'health_check',
            false,
            $category,
            $durationMs,
        );

        return $model->fresh();
    }
}
