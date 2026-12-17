<?php

declare(strict_types=1);

namespace LiteLlm\Client\Http;

/** @internal */
final readonly class TransportResult
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, list<string>> $headers
     */
    public function __construct(public array $data, public array $headers)
    {
    }

    public function requestId(): ?string
    {
        return $this->headers['x-request-id'][0] ?? $this->headers['x-litellm-call-id'][0] ?? null;
    }
}
