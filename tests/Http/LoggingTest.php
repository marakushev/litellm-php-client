<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests\Http;

use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;
use LiteLlm\Client\LiteLlmClient;
use LiteLlm\Client\Tests\Fixtures;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class LoggingTest extends TestCase
{
    public function testLoggerReceivesOnlyTechnicalMetadata(): void
    {
        $logger = new class extends AbstractLogger {
            public array $records = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = [$level, (string) $message, $context];
            }
        };
        $client = new LiteLlmClient(
            'https://private-host.test/v1',
            'private-key',
            new MockHttpClient(new MockResponse(json_encode(Fixtures::chat()), ['response_headers' => ['x-request-id: safe-id']])),
            'assistant',
            logger: $logger,
        );
        $client->chat()->create(new ChatRequest([Message::user('private-prompt')], metadata: ['private-meta' => 'private-value']));
        $logged = json_encode($logger->records, JSON_UNESCAPED_UNICODE);
        foreach (['private-key', 'private-prompt', 'private-value', 'private-host.test', 'Привет'] as $value) {
            self::assertStringNotContainsString($value, $logged);
        }
        self::assertCount(2, $logger->records);
        self::assertSame('safe-id', $logger->records[1][2]['request_id']);
    }
}
