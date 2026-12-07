<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiReviewProvider implements ReviewDraftProviderInterface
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
        $apiKey = config('reviewflow.ai.gemini.api_key');
        $model = config('reviewflow.ai.gemini.model', 'gemini-2.5-flash');
        $timeout = (int) config('reviewflow.ai.timeout', 12);

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('Gemini API key is not configured.');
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
            throw new RuntimeException('Gemini API request failed with status ' . $response->status());
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini API returned an empty response.');
        }

        return $this->parseSuggestionsJson($text);
    }
}
