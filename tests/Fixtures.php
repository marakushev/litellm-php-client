<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests;

final class Fixtures
{
    public static function chat(array $overrides = []): array
    {
        return array_replace([
            'id' => 'chat-1', 'model' => 'assistant', 'object' => 'chat.completion',
            'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => 'Привет', 'tool_calls' => null], 'finish_reason' => 'stop']],
            'usage' => ['prompt_tokens' => 3, 'completion_tokens' => 2, 'total_tokens' => 5],
        ], $overrides);
    }

    public static function event(array $choices, ?array $usage = null): string
    {
        return 'data: ' . json_encode(['id' => 'stream-1', 'model' => 'assistant', 'choices' => $choices, 'usage' => $usage], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\r\n\r\n";
    }
}
