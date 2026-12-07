<?php

namespace App\Services\AI;

readonly class ReviewDraftContext
{
    /**
     * @param  list<string>  $selectedTopics
     */
    public function __construct(
        public string $businessName,
        public ?string $businessCategory,
        public ?string $businessDescription,
        public array $selectedTopics,
        public ?string $customerNote,
        public string $languageCode,
        public string $languageLabel,
        public string $tone,
        public bool $isRegeneration = false,
        public ?string $previousDraft = null,
    ) {
    }
}

