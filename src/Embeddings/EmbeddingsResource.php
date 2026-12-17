<?php

declare(strict_types=1);

namespace LiteLlm\Client\Embeddings;

use LiteLlm\Client\Http\Transport;
use LiteLlm\Client\RequestOptions;

final readonly class EmbeddingsResource
{
    public function __construct(private Transport $transport, private ?string $defaultModel = null)
    {
    }

    public function create(EmbeddingRequest $request, ?RequestOptions $options = null): EmbeddingResponse
    {
        $result = $this->transport->json('POST', 'embeddings', $request->toArray($this->defaultModel), $options);
        return new EmbeddingResponse($result->data, $result->requestId(), $result->headers);
    }
}
