<?php

declare(strict_types=1);

namespace LiteLlm\Client\Embeddings;

use LiteLlm\Client\Exception\ProtocolException;

final readonly class Embedding
{
    public int $index;
    /** @var list<float> */
    public array $vector;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        if (!is_int($raw['index'] ?? null) || !is_array($raw['embedding'] ?? null) || !array_is_list($raw['embedding'])) {
            throw new ProtocolException('Invalid embedding response.');
        }
        $vector = [];
        foreach ($raw['embedding'] as $value) {
            if (!is_float($value) && !is_int($value)) {
                throw new ProtocolException('Embedding vector must contain numbers.');
            }
            $vector[] = (float) $value;
        }
        $this->index = $raw['index'];
        $this->vector = $vector;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
