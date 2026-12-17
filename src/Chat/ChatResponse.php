<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Exception\ProtocolException;
use LiteLlm\Client\Internal\Payload;
use LiteLlm\Client\Usage;

final readonly class ChatResponse
{
    public string $id;
    public string $model;
    /** @var list<Choice> */
    public array $choices;
    public ?Usage $usage;

    /**
     * @param array<string, mixed> $raw
     * @param array<string, list<string>> $headers
     */
    public function __construct(private array $raw, public ?string $requestId = null, public array $headers = [])
    {
        $this->id = Payload::string($raw, 'id');
        $this->model = Payload::string($raw, 'model');
        $this->choices = array_map(static fn (array $item): Choice => new Choice($item), Payload::objects($raw, 'choices'));
        $this->usage = is_array($raw['usage'] ?? null) ? new Usage($raw['usage']) : null;
    }

    public function firstChoice(): Choice
    {
        return $this->choices[0] ?? throw new ProtocolException('Chat response contains no choices.');
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }
}
