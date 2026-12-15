<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiReviewProvider implements ReviewDraftProviderInterface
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
        $apiKey = $this->aiConfig->apiKey('openai');
        $model = $this->aiConfig->modelId('openai');
        $baseUrl = $this->aiConfig->openaiBaseUrl();
        $timeout = $this->aiConfig->timeout();

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new AiProviderException('OpenAI API key is not configured.', AiExceptionClassifier::CAT_AUTH, true);
        }

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'temperature' => $context->isRegeneration ? 0.85 : 0.7,
                'max_tokens' => 650,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $this->promptBuilder->systemInstruction(),
                    ],
                    [
                        'role' => 'user',
                        'content' => $this->promptBuilder->userPrompt($context),
                    ],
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

        $text = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('OpenAI API returned an empty response.');
        }

        return $this->parseSuggestionsJson($text);
    }
}
