<?php

namespace App\Services\AI;

class AiProviderException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $category = AiExceptionClassifier::CAT_UNKNOWN,
        public readonly bool $recoverable = true,
        public readonly bool $markDeprecated = false,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
