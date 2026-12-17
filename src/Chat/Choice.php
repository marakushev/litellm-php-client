<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Exception\ProtocolException;

final readonly class Choice
{
    public int $index;
    public ?string $finishReason;
    public ResponseMessage $message;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        if (!is_int($raw['index'] ?? null) || !is_array($raw['message'] ?? null)) {
            throw new ProtocolException('Invalid chat choice.');
        }
        $this->index = $raw['index'];
        $this->finishReason = is_string($raw['finish_reason'] ?? null) ? $raw['finish_reason'] : null;
        $this->message = new ResponseMessage($raw['message']);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
