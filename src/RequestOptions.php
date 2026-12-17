<?php

declare(strict_types=1);

namespace LiteLlm\Client;

final readonly class RequestOptions
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public ?float $timeout = null,
        public ?float $maxDuration = null,
        public array $headers = [],
        public ?array $metadata = null,
    ) {
        if (($timeout !== null && $timeout <= 0) || ($maxDuration !== null && $maxDuration <= 0)) {
            throw new \InvalidArgumentException('Timeouts must be positive.');
        }
        foreach ($headers as $name => $value) {
            if (!preg_match('/^[a-zA-Z0-9!#$%&\x27*+.^_`|~-]+$/D', $name) || strpbrk($value, "\r\n") !== false) {
                throw new \InvalidArgumentException('Invalid HTTP header.');
            }
            if (in_array(strtolower($name), ['authorization', 'content-type', 'accept', 'host'], true)) {
                throw new \InvalidArgumentException('Cannot override reserved HTTP header: ' . $name);
            }
        }
    }
}
