<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiReviewProvider implements ReviewDraftProviderInterface
{
    use ParsesJsonSuggestions;

    public function __construct(
        private readonly ReviewPromptBuilder $promptBuilder,
        private readonly AiConfigurationService $aiConfig,
    ) {
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    public function generate(ReviewDraftContext $context): array
    {
        $apiKey = $this->aiConfig->apiKey('gemini');
        $model = $this->aiConfig->modelId('gemini');
        $timeout = $this->aiConfig->timeout();

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new AiProviderException('Gemini API key is not configured.', AiExceptionClassifier::CAT_AUTH, true);
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($endpoint, [
                'systemInstruction' => [
                    'parts' => [
                        ['text' => $this->promptBuilder->systemInstruction()],
                    ],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $this->promptBuilder->userPrompt($context)],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => $context->isRegeneration ? 0.85 : 0.7,
                    'maxOutputTokens' => 650,
                ],
            ]);

        if (! $response->successful()) {
            $classified = AiExceptionClassifier::classifyHttpFailure(
                $response->status(),
                (string) (data_get($response->json(), 'error.message') ?? '')
            );

            throw new AiProviderException(
                $classified['safe_message'],
                $classified['category'],
                $classified['recoverable'],
                $classified['mark_deprecated']
            );
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini API returned an empty response.');
        }

        return $this->parseSuggestionsJson($text);
    }
}
