<?php

declare(strict_types=1);

namespace LiteLlm\Client;

use LiteLlm\Client\Chat\ChatResource;
use LiteLlm\Client\Embeddings\EmbeddingsResource;
use LiteLlm\Client\Http\Transport;
use LiteLlm\Client\Models\ModelsResource;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class LiteLlmClient implements LiteLlmClientInterface
{
    private readonly ChatResource $chat;
    private readonly EmbeddingsResource $embeddings;
    private readonly ModelsResource $models;

    public function __construct(
        string $baseUri,
        #[\SensitiveParameter] string $apiKey,
        ?HttpClientInterface $httpClient = null,
        ?string $defaultModel = null,
        float $timeout = 60.0,
        float $maxDuration = 180.0,
        ?LoggerInterface $logger = null,
    ) {
        $transport = new Transport($httpClient ?? HttpClient::create(), $baseUri, $apiKey, $timeout, $maxDuration, $logger);
        $this->chat = new ChatResource($transport, $defaultModel);
        $this->embeddings = new EmbeddingsResource($transport, $defaultModel);
        $this->models = new ModelsResource($transport);
    }

    public function chat(): ChatResource
    {
        return $this->chat;
    }

    public function embeddings(): EmbeddingsResource
    {
        return $this->embeddings;
    }

    public function models(): ModelsResource
    {
        return $this->models;
    }
}
