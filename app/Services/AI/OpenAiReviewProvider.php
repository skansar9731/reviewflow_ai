<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiReviewProvider implements ReviewDraftProviderInterface
{
    use ParsesJsonSuggestions;

    public function __construct(private readonly ReviewPromptBuilder $promptBuilder)
    {
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    public function generate(ReviewDraftContext $context): array
    {
        $apiKey = config('reviewflow.ai.openai.api_key');
        $model = config('reviewflow.ai.openai.model', 'gpt-4o-mini');
        $baseUrl = rtrim((string) config('reviewflow.ai.openai.base_url', 'https://api.openai.com/v1'), '/');
        $timeout = (int) config('reviewflow.ai.timeout', 12);

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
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
            throw new RuntimeException('OpenAI API request failed with status ' . $response->status());
        }

        $text = data_get($response->json(), 'choices.0.message.content');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('OpenAI API returned an empty response.');
        }

        return $this->parseSuggestionsJson($text);
    }
}
