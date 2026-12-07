<?php

namespace App\Services\AI;

use RuntimeException;

trait ParsesJsonSuggestions
{
    /**
     * Parse structured suggestions JSON returned by an LLM provider.
     *
     * @return list<array{style: string, text: string}>
     */
    protected function parseSuggestionsJson(string $raw): array
    {
        $cleaned = trim($raw);
        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $cleaned) ?? $cleaned;

        $decoded = json_decode(trim($cleaned), true);

        if (! is_array($decoded) || ! isset($decoded['suggestions']) || ! is_array($decoded['suggestions'])) {
            throw new RuntimeException('AI provider returned malformed suggestions JSON.');
        }

        $suggestions = [];
        foreach ($decoded['suggestions'] as $item) {
            if (! is_array($item) || ! isset($item['text']) || ! is_string($item['text'])) {
                continue;
            }

            $text = trim($item['text']);
            if ($text === '') {
                continue;
            }

            $style = isset($item['style']) && is_string($item['style']) && trim($item['style']) !== ''
                ? trim($item['style'])
                : 'Option ' . (count($suggestions) + 1);

            $suggestions[] = [
                'style' => $style,
                'text' => $text,
            ];
        }

        if ($suggestions === []) {
            throw new RuntimeException('AI provider returned no usable suggestions.');
        }

        return array_slice($suggestions, 0, 3);
    }
}

