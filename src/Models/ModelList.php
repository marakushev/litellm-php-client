<?php

declare(strict_types=1);

namespace LiteLlm\Client\Models;

use LiteLlm\Client\Internal\Payload;

final readonly class ModelList
{
    /** @var list<Model> */
    public array $data;

    /**
     * @param array<string, mixed> $raw
     * @param array<string, list<string>> $headers
     */
    public function __construct(private array $raw, public ?string $requestId = null, public array $headers = [])
    {
        $this->data = array_map(static fn (array $model): Model => new Model($model), Payload::objects($raw, 'data'));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
