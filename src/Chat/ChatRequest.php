<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Internal\Json;

final readonly class ChatRequest
{
    /**
     * @param list<Message> $messages
     * @param list<array<string, mixed>> $tools
     * @param string|array<string, mixed>|null $toolChoice
     * @param array<string, mixed>|null $responseFormat
     * @param array<string, mixed>|null $metadata
     * @param array<string, mixed> $extra
     */
    public function __construct(
        public array $messages,
        public ?string $model = null,
        public ?float $temperature = null,
        public ?int $maxCompletionTokens = null,
        public ?int $n = null,
        public array $tools = [],
        public string|array|null $toolChoice = null,
        public ?array $responseFormat = null,
        public ?string $user = null,
        public ?array $metadata = null,
        public array $extra = [],
    ) {
        if ($messages === [] || !array_is_list($messages)) {
            throw new \InvalidArgumentException('Messages must be a non-empty list.');
        }
        foreach ($messages as $message) {
            if (!$message instanceof Message) {
                throw new \InvalidArgumentException('Each message must be a Message object.');
            }
        }
        if (($n !== null && $n < 1) || ($maxCompletionTokens !== null && $maxCompletionTokens < 1)) {
            throw new \InvalidArgumentException('n and maxCompletionTokens must be positive.');
        }
        Json::validateExtra($extra, ['model', 'messages', 'temperature', 'max_completion_tokens', 'n', 'tools', 'tool_choice', 'response_format', 'user', 'metadata', 'stream']);
    }

    /** @return array<string, mixed> */
    public function toArray(?string $defaultModel = null): array
    {
        $model = $this->model ?? $defaultModel;
        if ($model === null || trim($model) === '') {
            throw new \InvalidArgumentException('A model is required in the request or client configuration.');
        }
        $data = ['model' => $model, 'messages' => array_map(static fn (Message $m): array => $m->toArray(), $this->messages)];
        foreach (
            [
            'temperature' => $this->temperature,
            'max_completion_tokens' => $this->maxCompletionTokens,
            'n' => $this->n,
            'tools' => $this->tools === [] ? null : $this->tools,
            'tool_choice' => $this->toolChoice,
            'response_format' => $this->responseFormat,
            'user' => $this->user,
            'metadata' => $this->metadata,
            ] as $key => $value
        ) {
            if ($value !== null) {
                $data[$key] = $value;
            }
        }
        return $data + $this->extra;
    }
}
