<?php

declare(strict_types=1);

namespace LiteLlm\Client\Models;

use LiteLlm\Client\Internal\Payload;

final readonly class Model
{
    public string $id;
    public ?string $ownedBy;

    /** @param array<string, mixed> $raw */
    public function __construct(private array $raw)
    {
        $this->id = Payload::string($raw, 'id');
        $this->ownedBy = is_string($raw['owned_by'] ?? null) ? $raw['owned_by'] : null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
