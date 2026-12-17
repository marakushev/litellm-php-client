<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests;

use LiteLlm\Client\Embeddings\EmbeddingRequest;
use LiteLlm\Client\LiteLlmClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ResourcesTest extends TestCase
{
    public function testEmbeddingBatchAndModels(): void
    {
        $http = new MockHttpClient(function ($method, $url, $options) {
            if ($method === 'POST') {
                self::assertSame('https://proxy.test/v1/embeddings', $url);
                $body = json_decode($options['body'], true);
                self::assertSame(['one', 'two'], $body['input']);
                self::assertSame('embed', $body['model']);
                self::assertSame('float', $body['encoding_format']);
                self::assertSame(2, $body['dimensions']);
                return new MockResponse('{"model":"embed","data":[{"index":0,"embedding":[0.1,1]},{"index":1,"embedding":[0.2,0.3]}],"usage":{"prompt_tokens":2,"total_tokens":2}}');
            }
            self::assertSame('https://proxy.test/v1/models', $url);
            self::assertArrayNotHasKey('body', $options);
            return new MockResponse('{"data":[{"id":"assistant","owned_by":"team","future":true}]}');
        });
        $client = new LiteLlmClient('https://proxy.test/v1', 'key', $http);
        $response = $client->embeddings()->create(new EmbeddingRequest(['one', 'two'], 'embed', dimensions: 2));
        self::assertSame([0.1, 1.0], $response->data[0]->vector);
        self::assertSame(2, $response->usage->promptTokens());
        $models = $client->models()->list();
        self::assertSame('assistant', $models->data[0]->id);
        self::assertSame('team', $models->data[0]->ownedBy);
        self::assertTrue($models->data[0]->toArray()['future']);
    }

    public function testSingleTextEmbeddingUsesDefaultModel(): void
    {
        $request = new EmbeddingRequest('hello');
        self::assertSame(['model' => 'embed', 'input' => 'hello', 'encoding_format' => 'float'], $request->toArray('embed'));
    }
}
