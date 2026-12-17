<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Exception\ProtocolException;

final readonly class ToolCallDelta
{
    public int $index;
    public ?string $id;
    public ?string $name;
    public ?string $arguments;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        if (!is_int($raw['index'] ?? null)) {
            throw new ProtocolException('Tool call delta requires an integer index.');
        }
        $this->index = $raw['index'];
        $this->id = is_string($raw['id'] ?? null) ? $raw['id'] : null;
        $function = is_array($raw['function'] ?? null) ? $raw['function'] : [];
        $this->name = is_string($function['name'] ?? null) ? $function['name'] : null;
        $this->arguments = is_string($function['arguments'] ?? null) ? $function['arguments'] : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
