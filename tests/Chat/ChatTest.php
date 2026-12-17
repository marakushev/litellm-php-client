<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests\Chat;

use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;
use LiteLlm\Client\LiteLlmClient;
use LiteLlm\Client\RequestOptions;
use LiteLlm\Client\Tests\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ChatTest extends TestCase
{
    public function testChatRequestAndResponsePreserveMetadataAndUnknownFields(): void
    {
        $raw = Fixtures::chat(['future_field' => ['enabled' => true]]);
        $http = new MockHttpClient(function (string $method, string $url, array $options) use ($raw): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame('https://proxy.test/prefix/v1/chat/completions', $url);
            self::assertContains('Authorization: Bearer test-key', $options['headers']);
            self::assertContains('X-Trace: trace-1', $options['headers']);
            self::assertSame(12.0, $options['timeout']);
            self::assertSame(90.0, $options['max_duration']);
            self::assertSame(0, $options['max_redirects']);
            $body = json_decode($options['body'], true, flags: JSON_THROW_ON_ERROR);
            self::assertSame('assistant', $body['model']);
            self::assertSame(0, $body['temperature']);
            self::assertFalse($body['stream']);
            self::assertSame(['app' => 'test', 'trace' => 'new'], $body['metadata']);
            self::assertSame(123, $body['seed']);
            return new MockResponse(json_encode($raw), ['response_headers' => ['x-request-id: req-1']]);
        });
        $client = new LiteLlmClient('https://proxy.test/prefix/v1/', 'test-key', $http, 'assistant');
        $request = new ChatRequest([Message::user('Привет')], temperature: 0.0, metadata: ['app' => 'test', 'trace' => 'old'], extra: ['seed' => 123]);
        $result = $client->chat()->create($request, new RequestOptions(12, 90, ['X-Trace' => 'trace-1'], ['trace' => 'new']));
        self::assertSame('Привет', $result->firstChoice()->message->text());
        self::assertSame('stop', $result->firstChoice()->finishReason);
        self::assertSame(5, $result->usage->totalTokens());
        self::assertSame('req-1', $result->requestId);
        self::assertSame($raw, $result->toArray());
    }

    public function testToolsAndStructuredOutputRoundTripWithoutExecutingTools(): void
    {
        $call = ['id' => 'call-1', 'type' => 'function', 'function' => ['name' => 'weather', 'arguments' => '{"city":"Paris"}']];
        $raw = Fixtures::chat(['choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [$call]], 'finish_reason' => 'tool_calls']]]);
        $schema = ['type' => 'json_schema', 'json_schema' => ['name' => 'answer', 'strict' => true, 'schema' => ['type' => 'object', 'properties' => (object) []]]];
        $http = new MockHttpClient(function ($method, $url, $options) use ($raw, $schema): MockResponse {
            $body = json_decode($options['body'], true);
            self::assertSame('function', $body['tools'][0]['type']);
            self::assertSame('auto', $body['tool_choice']);
            self::assertSame('json_schema', $body['response_format']['type']);
            self::assertStringContainsString('"properties":{}', $options['body']);
            return new MockResponse(json_encode($raw));
        });
        $request = new ChatRequest([Message::user('Weather?')], 'assistant', tools: [['type' => 'function', 'function' => ['name' => 'weather']]], toolChoice: 'auto', responseFormat: $schema);
        $result = (new LiteLlmClient('https://proxy.test/v1', 'key', $http))->chat()->create($request);
        self::assertNull($result->firstChoice()->message->text());
        self::assertSame('weather', $result->firstChoice()->message->toolCalls[0]->name);
        self::assertSame('{"city":"Paris"}', $result->firstChoice()->message->toolCalls[0]->arguments);
        self::assertSame($call, $result->firstChoice()->message->toolCalls[0]->toArray());
        $followup = new ChatRequest([Message::assistant(null, [$call]), Message::tool('call-1', '{"temperature":20}')], 'assistant');
        self::assertSame('call-1', $followup->toArray()['messages'][1]['tool_call_id']);
    }

    public function testImagesAndMultipleChoicesAndRefusal(): void
    {
        $content = [['type' => 'text', 'text' => 'Describe'], ['type' => 'image_url', 'image_url' => ['url' => 'https://example.test/a.png']]];
        $request = new ChatRequest([Message::user($content)], 'vision', n: 2);
        self::assertSame($content, $request->toArray()['messages'][0]['content']);
        $raw = Fixtures::chat(['choices' => [
            ['index' => 0, 'message' => ['role' => 'assistant', 'content' => null, 'refusal' => 'Cannot answer'], 'finish_reason' => 'stop'],
            ['index' => 1, 'message' => ['role' => 'assistant', 'content' => 'Second'], 'finish_reason' => 'length'],
        ]]);
        $client = new LiteLlmClient('https://proxy.test/v1', 'key', new MockHttpClient(new MockResponse(json_encode($raw))));
        $response = $client->chat()->create($request);
        self::assertCount(2, $response->choices);
        self::assertSame('Cannot answer', $response->choices[0]->message->refusal);
        self::assertSame('length', $response->choices[1]->finishReason);
    }

    public function testMissingModelFailsBeforeHttpRequest(): void
    {
        $client = new LiteLlmClient('https://proxy.test/v1', 'key', new MockHttpClient());
        $this->expectException(\InvalidArgumentException::class);
        $client->chat()->create(new ChatRequest([Message::user('test')]));
    }

    public function testExtraCannotReplaceTypedFields(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ChatRequest([Message::user('test')], extra: ['stream' => true]);
    }
}
