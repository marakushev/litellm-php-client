<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Exception\ProtocolException;
use LiteLlm\Client\Internal\Payload;

final readonly class DeltaChoice
{
    public int $index;
    public ?string $text;
    public ?string $role;
    public ?string $refusal;
    public ?string $finishReason;
    /** @var list<ToolCallDelta> */
    public array $toolCalls;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        if (!is_int($raw['index'] ?? null) || !is_array($raw['delta'] ?? null)) {
            throw new ProtocolException('Invalid streaming choice.');
        }
        $delta = $raw['delta'];
        $this->index = $raw['index'];
        $this->text = is_string($delta['content'] ?? null) ? $delta['content'] : null;
        $this->role = is_string($delta['role'] ?? null) ? $delta['role'] : null;
        $this->refusal = is_string($delta['refusal'] ?? null) ? $delta['refusal'] : null;
        $this->finishReason = is_string($raw['finish_reason'] ?? null) ? $raw['finish_reason'] : null;
        $this->toolCalls = array_map(static fn (array $item): ToolCallDelta => new ToolCallDelta($item), Payload::objects(['tool_calls' => $delta['tool_calls'] ?? []], 'tool_calls'));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
