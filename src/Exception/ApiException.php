<?php

declare(strict_types=1);

namespace LiteLlm\Client\Exception;

class ApiException extends LiteLlmException
{
    /** @param array<string, mixed> $error */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?string $requestId = null,
        public readonly array $error = [],
        public readonly ?string $retryAfter = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
