<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Log;
use Throwable;

class ReviewDraftService
{
    public function __construct(private readonly TemplateFallbackProvider $fallbackProvider)
    {
    }

    public function generate(ReviewDraftContext $context): ReviewDraftResult
    {
        $driver = (string) config('reviewflow.ai.driver', 'fallback');

        if ($driver === 'fallback') {
            $suggestions = $this->sanitizeSuggestions($this->fallbackProvider->generate($context));

            return new ReviewDraftResult(
                suggestions: $suggestions,
                draft: $suggestions[0]['text'],
                usedFallback: false,
            );
        }

        try {
            $provider = $this->resolveProvider($driver);
            $suggestions = $this->sanitizeSuggestions($provider->generate($context));

            if ($suggestions === []) {
                throw new \RuntimeException('Provider returned empty sanitized suggestions.');
            }

            return new ReviewDraftResult(
                suggestions: $suggestions,
                draft: $suggestions[0]['text'],
                usedFallback: false,
            );
        } catch (Throwable $exception) {
            Log::warning('AI review draft generation failed; using template fallback.', [
                'driver' => $driver,
            ]);

            $fallbackSuggestions = $this->sanitizeSuggestions($this->fallbackProvider->generate($context));

            return new ReviewDraftResult(
                suggestions: $fallbackSuggestions,
                draft: $fallbackSuggestions[0]['text'],
                usedFallback: true,
                notice: 'AI assistant is temporarily unavailable, so we prepared clean drafts from your selected topics. Feel free to edit before posting.',
            );
        }
    }

    protected function resolveProvider(string $driver): ReviewDraftProviderInterface
    {
        return match ($driver) {
            'gemini' => app(GeminiReviewProvider::class),
            'openai' => app(OpenAiReviewProvider::class),
            default => $this->fallbackProvider,
        };
    }

    /**
     * @param  list<array{style: string, text: string}>  $suggestions
     * @return list<array{style: string, text: string}>
     */
    private function sanitizeSuggestions(array $suggestions): array
    {
        $clean = [];

        foreach ($suggestions as $item) {
            $text = $this->sanitizeText((string) ($item['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $style = $this->sanitizeText((string) ($item['style'] ?? 'Option'));
            $clean[] = [
                'style' => mb_substr($style !== '' ? $style : 'Option', 0, 40),
                'text' => $text,
            ];
        }

        return array_slice($clean, 0, 3);
    }

    private function sanitizeText(string $text): string
    {
        $clean = strip_tags($text);
        $clean = trim($clean, " \t\n\r\0\x0B\"'");
        $clean = preg_replace("/\r\n|\r/", "\n", $clean) ?? $clean;
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;

        return mb_substr(trim($clean), 0, 1500);
    }
}
