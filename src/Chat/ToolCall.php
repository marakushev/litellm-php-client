<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Internal\Payload;

final readonly class ToolCall
{
    public string $id;
    public string $name;
    public string $arguments;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        $this->id = Payload::string($raw, 'id');
        $function = $raw['function'] ?? null;
        if (!is_array($function)) {
            throw new \LiteLlm\Client\Exception\ProtocolException('Invalid tool call function.');
        }
        $this->name = Payload::string($function, 'name');
        $this->arguments = Payload::string($function, 'arguments');
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
