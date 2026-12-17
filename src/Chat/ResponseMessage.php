<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Internal\Payload;

final readonly class ResponseMessage
{
    /** @var list<ToolCall> */
    public array $toolCalls;
    public ?string $refusal;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        $this->toolCalls = array_map(static fn (array $call): ToolCall => new ToolCall($call), Payload::objects(['tool_calls' => $raw['tool_calls'] ?? []], 'tool_calls'));
        $this->refusal = is_string($raw['refusal'] ?? null) ? $raw['refusal'] : null;
    }

    public function text(): ?string
    {
        return is_string($this->raw['content'] ?? null) ? $this->raw['content'] : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
