<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Internal\Payload;
use LiteLlm\Client\Usage;

final readonly class ChatChunk
{
    public string $id;
    public string $model;
    /** @var list<DeltaChoice> */
    public array $choices;
    public ?Usage $usage;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        $this->id = Payload::string($raw, 'id');
        $this->model = Payload::string($raw, 'model');
        $this->choices = array_map(static fn (array $choice): DeltaChoice => new DeltaChoice($choice), Payload::objects($raw, 'choices'));
        $this->usage = is_array($raw['usage'] ?? null) ? new Usage($raw['usage']) : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
