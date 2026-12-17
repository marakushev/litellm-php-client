<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Http\Transport;
use LiteLlm\Client\RequestOptions;

final readonly class ChatResource
{
    public function __construct(private Transport $transport, private ?string $defaultModel = null)
    {
    }

    public function create(ChatRequest $request, ?RequestOptions $options = null): ChatResponse
    {
        $result = $this->transport->json('POST', 'chat/completions', $request->toArray($this->defaultModel) + ['stream' => false], $options);
        return new ChatResponse($result->data, $result->requestId(), $result->headers);
    }

    public function stream(ChatRequest $request, ?RequestOptions $options = null): ChatStream
    {
        $body = $request->toArray($this->defaultModel) + ['stream' => true, 'stream_options' => ['include_usage' => true]];
        return new ChatStream($this->transport, $this->transport->request('POST', 'chat/completions', $body, $options, true));
    }
}
