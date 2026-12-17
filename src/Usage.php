<?php

declare(strict_types=1);

namespace LiteLlm\Client;

final readonly class Usage
{
    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
    }

    public function promptTokens(): ?int
    {
        return isset($this->raw['prompt_tokens']) ? (int) $this->raw['prompt_tokens'] : null;
    }

    public function completionTokens(): ?int
    {
        return isset($this->raw['completion_tokens']) ? (int) $this->raw['completion_tokens'] : null;
    }

    public function totalTokens(): ?int
    {
        return isset($this->raw['total_tokens']) ? (int) $this->raw['total_tokens'] : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
