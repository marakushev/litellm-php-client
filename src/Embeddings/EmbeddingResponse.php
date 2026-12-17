<?php

declare(strict_types=1);

namespace LiteLlm\Client\Embeddings;

use LiteLlm\Client\Internal\Payload;
use LiteLlm\Client\Usage;

final readonly class EmbeddingResponse
{
    public string $model;
    /** @var list<Embedding> */
    public array $data;
    public ?Usage $usage;

    /**
     * @param array<string, mixed> $raw
     * @param array<string, list<string>> $headers
     */
    public function __construct(private array $raw, public ?string $requestId = null, public array $headers = [])
    {
        $this->model = Payload::string($raw, 'model');
        $this->data = array_map(static fn (array $item): Embedding => new Embedding($item), Payload::objects($raw, 'data'));
        $this->usage = is_array($raw['usage'] ?? null) ? new Usage($raw['usage']) : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
