<?php

namespace App\Services\AI;

readonly class ReviewDraftResult
{
    /**
     * @param  list<array{style: string, text: string}>  $suggestions
     */
    public function __construct(
        public array $suggestions,
        public string $draft,
        public bool $usedFallback,
        public ?string $notice = null,
    ) {
    }
}
