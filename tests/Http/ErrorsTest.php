<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests\Http;

use LiteLlm\Client\Exception\ApiException;
use LiteLlm\Client\Exception\AuthenticationException;
use LiteLlm\Client\Exception\ProtocolException;
use LiteLlm\Client\Exception\RateLimitException;
use LiteLlm\Client\Exception\ServerException;
use LiteLlm\Client\Exception\TransportException;
use LiteLlm\Client\LiteLlmClient;
use LiteLlm\Client\RequestOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ErrorsTest extends TestCase
{
    #[DataProvider('statuses')]
    public function testHttpErrorsKeepStatusRequestIdAndNeverRetry(int $status, string $class): void
    {
        $http = new MockHttpClient(new MockResponse('{"error":{"message":"sensitive content","code":"test"}}', ['http_code' => $status, 'response_headers' => ['x-litellm-call-id: call-1', 'retry-after: 10']]));
        try {
            (new LiteLlmClient('https://proxy.test/v1', 'key', $http))->models()->list();
            self::fail('Expected HTTP error.');
        } catch (ApiException $e) {
            self::assertInstanceOf($class, $e);
            self::assertSame($status, $e->statusCode);
            self::assertSame('call-1', $e->requestId);
            self::assertSame('10', $e->retryAfter);
            self::assertSame('test', $e->error['code']);
            self::assertStringNotContainsString('sensitive', $e->getMessage());
            self::assertSame(1, $http->getRequestsCount());
        }
    }

    public static function statuses(): iterable
    {
        yield [400, ApiException::class];
        yield [401, AuthenticationException::class];
        yield [403, AuthenticationException::class];
        yield [429, RateLimitException::class];
        yield [503, ServerException::class];
        yield [302, ApiException::class];
    }

    public function testHtmlGatewayErrorKeepsHttpStatus(): void
    {
        $client = new LiteLlmClient('https://proxy.test/v1', 'key', new MockHttpClient(new MockResponse('<html>bad gateway</html>', ['http_code' => 502])));
        $this->expectException(ServerException::class);
        $client->models()->list();
    }

    #[DataProvider('invalidBodies')]
    public function testInvalidSuccessfulPayloadIsProtocolError(string $body): void
    {
        $client = new LiteLlmClient('https://proxy.test/v1', 'key', new MockHttpClient(new MockResponse($body)));
        $this->expectException(ProtocolException::class);
        $client->models()->list();
    }

    public static function invalidBodies(): iterable
    {
        yield ['not-json'];
        yield ['[]'];
        yield ['{}'];
        yield ['{"data":[{"id":42}]}'];
    }

    public function testTransportFailureIsWrapped(): void
    {
        $response = new MockResponse((function () {
            throw new \RuntimeException('connection dropped');
            yield '';
        })());
        $client = new LiteLlmClient('https://proxy.test/v1', 'key', new MockHttpClient($response));
        $this->expectException(TransportException::class);
        $client->models()->list();
    }

    #[DataProvider('invalidHeaders')]
    public function testUnsafeOrReservedHeadersAreRejected(array $headers): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RequestOptions(headers: $headers);
    }

    public static function invalidHeaders(): iterable
    {
        yield [['authorization' => 'other-key']];
        yield [['X-Test' => "value\r\nInjected: yes"]];
        yield [["Bad Name" => 'value']];
    }
}
