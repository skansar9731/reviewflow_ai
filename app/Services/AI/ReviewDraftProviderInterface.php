<?php

namespace App\Services\AI;

interface ReviewDraftProviderInterface
{
    /**
     * Generate multiple distinct review suggestions for the given context.
     *
     * @return list<array{style: string, text: string}>
     */
    public function generate(ReviewDraftContext $context): array;
}
