<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

final readonly class Message
{
    /**
     * @param string|list<array<string, mixed>>|null $content
     * @param list<array<string, mixed>> $toolCalls
     */
    public function __construct(
        public string $role,
        public string|array|null $content,
        public ?string $toolCallId = null,
        public array $toolCalls = [],
    ) {
        if (!in_array($role, ['system', 'developer', 'user', 'assistant', 'tool'], true)) {
            throw new \InvalidArgumentException('Invalid message role.');
        }
        if ($role === 'tool' && ($toolCallId === null || $toolCallId === '')) {
            throw new \InvalidArgumentException('Tool messages require a tool call ID.');
        }
    }

    public static function system(string $text): self
    {
        return new self('system', $text);
    }

    /** @param string|list<array<string, mixed>> $content */
    public static function user(string|array $content): self
    {
        return new self('user', $content);
    }

    /** @param list<array<string, mixed>> $toolCalls */
    public static function assistant(?string $text, array $toolCalls = []): self
    {
        return new self('assistant', $text, toolCalls: $toolCalls);
    }

    public static function tool(string $toolCallId, string $result): self
    {
        return new self('tool', $result, $toolCallId);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $data = ['role' => $this->role, 'content' => $this->content];
        if ($this->toolCallId !== null) {
            $data['tool_call_id'] = $this->toolCallId;
        }
        if ($this->toolCalls !== []) {
            $data['tool_calls'] = $this->toolCalls;
        }
        return $data;
    }
}
