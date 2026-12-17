<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests\Chat;

use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;
use LiteLlm\Client\Exception\ApiException;
use LiteLlm\Client\Exception\ProtocolException;
use LiteLlm\Client\Exception\TransportException;
use LiteLlm\Client\LiteLlmClient;
use LiteLlm\Client\Tests\Fixtures;
use LiteLlm\Client\Tests\TrackingHttpClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Response\MockResponse;

final class StreamingTest extends TestCase
{
    private \Symfony\Contracts\HttpClient\ResponseInterface $issuedResponse;

    #[DataProvider('chunkSizes')]
    public function testStreamingHandlesArbitraryByteBoundaries(int $size): void
    {
        $text = ": heartbeat\r\n\r\n" . Fixtures::event([['index' => 0, 'delta' => ['role' => 'assistant', 'content' => 'Привет 🌍'], 'finish_reason' => null]])
            . Fixtures::event([['index' => 0, 'delta' => [], 'finish_reason' => 'stop']])
            . Fixtures::event([], ['prompt_tokens' => 3, 'completion_tokens' => 2, 'total_tokens' => 5]) . "data: [DONE]\r\n\r\n";
        $response = new MockResponse((function () use ($text, $size) {
            yield from str_split($text, $size);
        })(), ['response_headers' => ['content-type: text/event-stream', 'x-request-id: stream-req']]);
        $http = new TrackingHttpClient(function ($method, $url, $options) use ($response) {
            self::assertFalse($options['buffer']);
            $body = json_decode($options['body'], true);
            self::assertTrue($body['stream']);
            self::assertTrue($body['stream_options']['include_usage']);
            return $response;
        });
        $stream = (new LiteLlmClient('https://proxy.test/v1', 'key', $http, 'assistant'))->chat()->stream(new ChatRequest([Message::user('Hi')]));
        $this->issuedResponse = $http->lastResponse;
        $chunks = iterator_to_array($stream);
        self::assertSame('Привет 🌍', $chunks[0]->choices[0]->text);
        self::assertSame('stop', $chunks[1]->choices[0]->finishReason);
        self::assertSame(5, $chunks[2]->usage->totalTokens());
        self::assertSame('stream-req', $stream->requestId());
        self::assertTrue($this->issuedResponse->getInfo('canceled'));
        $this->expectException(\LogicException::class);
        iterator_to_array($stream);
    }

    public static function chunkSizes(): iterable
    {
        yield 'single byte including UTF-8' => [1];
        yield 'small chunks' => [7];
        yield 'all frames together' => [10000];
    }

    public function testToolArgumentsAreReturnedAsFragments(): void
    {
        $sse = Fixtures::event([['index' => 0, 'delta' => ['tool_calls' => [['index' => 0, 'id' => 'call-1', 'function' => ['name' => 'weather', 'arguments' => '{"ci']]]]]])
            . Fixtures::event([['index' => 0, 'delta' => ['tool_calls' => [['index' => 0, 'function' => ['arguments' => 'ty":"Paris"}']]]], 'finish_reason' => 'tool_calls']]) . "data: [DONE]\n\n";
        $response = new MockResponse((function () use ($sse) {
            yield $sse;
        })());
        $stream = $this->stream($response);
        $parts = iterator_to_array($stream);
        self::assertSame('call-1', $parts[0]->choices[0]->toolCalls[0]->id);
        self::assertSame('{"city":"Paris"}', $parts[0]->choices[0]->toolCalls[0]->arguments . $parts[1]->choices[0]->toolCalls[0]->arguments);
    }

    public function testTruncatedStreamIsNotSilentlyAccepted(): void
    {
        $response = new MockResponse((function () {
            yield Fixtures::event([['index' => 0, 'delta' => ['content' => 'partial']]]);
        })());
        try {
            $this->expectException(ProtocolException::class);
            iterator_to_array($this->stream($response));
        } finally {
            self::assertTrue($this->issuedResponse->getInfo('canceled'));
        }
    }

    public function testErrorInsideStreamRetainsRequestIdAndClosesConnection(): void
    {
        $response = new MockResponse((function () {
            yield "data: {\"error\":{\"message\":\"upstream failure\"}}\n\n";
        })(), ['response_headers' => ['x-request-id: bad-stream']]);
        try {
            iterator_to_array($this->stream($response));
            self::fail('Expected stream error.');
        } catch (ApiException $e) {
            self::assertSame(200, $e->statusCode);
            self::assertSame('bad-stream', $e->requestId);
            self::assertSame('upstream failure', $e->error['message']);
            self::assertTrue($this->issuedResponse->getInfo('canceled'));
        }
    }

    public function testTimeoutClosesStream(): void
    {
        $response = new MockResponse((function () {
            yield '';
        })());
        try {
            $this->expectException(TransportException::class);
            iterator_to_array($this->stream($response));
        } finally {
            self::assertTrue($this->issuedResponse->getInfo('canceled'));
        }
    }

    public function testCloseBeforeReadingAndAfterEarlyExit(): void
    {
        $response = new MockResponse((function () {
            yield Fixtures::event([['index' => 0, 'delta' => ['content' => 'first']]]);
            yield "data: [DONE]\n\n";
        })());
        $stream = $this->stream($response);
        foreach ($stream as $chunk) {
            self::assertSame('first', $chunk->choices[0]->text);
            break;
        }
        $stream->close();
        self::assertTrue($this->issuedResponse->getInfo('canceled'));
        $stream = $this->stream(new MockResponse(''));
        $stream->close();
        $this->expectException(\LogicException::class);
        iterator_to_array($stream);
    }


    public function testCloseWhileIteratorIsRetainedDoesNotYieldAnotherBufferedEvent(): void
    {
        $sse = Fixtures::event([['index' => 0, 'delta' => ['content' => 'first']]])
            . Fixtures::event([['index' => 0, 'delta' => ['content' => 'second']]]) . "data: [DONE]\n\n";
        $stream = $this->stream(new MockResponse((function () use ($sse) {
            yield $sse;
        })()));
        $iterator = $stream->getIterator();
        $iterator->rewind();
        self::assertSame('first', $iterator->current()->choices[0]->text);
        $stream->close();
        $iterator->next();
        self::assertFalse($iterator->valid());
        self::assertTrue($stream->isClosed());
    }

    public function testHttpFailureBeforeStreamingStillClosesResponse(): void
    {
        $stream = $this->stream(new MockResponse('{"error":{"code":"rate_limited"}}', ['http_code' => 429]));
        try {
            $this->expectException(\LiteLlm\Client\Exception\RateLimitException::class);
            iterator_to_array($stream);
        } finally {
            self::assertTrue($stream->isClosed());
            self::assertTrue($this->issuedResponse->getInfo('canceled'));
        }
    }

    public function testInvalidJsonInStreamIsProtocolError(): void
    {
        $stream = $this->stream(new MockResponse((function () {
            yield "data: {broken-json}\n\n";
        })()));
        $this->expectException(ProtocolException::class);
        iterator_to_array($stream);
    }

    private function stream(MockResponse $response): \LiteLlm\Client\Chat\ChatStream
    {
        $http = new TrackingHttpClient($response);
        $stream = (new LiteLlmClient('https://proxy.test/v1', 'key', $http, 'assistant'))->chat()->stream(new ChatRequest([Message::user('Hi')]));
        $this->issuedResponse = $http->lastResponse;
        return $stream;
    }
}
