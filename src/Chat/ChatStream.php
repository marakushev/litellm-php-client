<?php

declare(strict_types=1);

namespace LiteLlm\Client\Chat;

use LiteLlm\Client\Exception\ApiException;
use LiteLlm\Client\Exception\ProtocolException;
use LiteLlm\Client\Exception\TransportException;
use LiteLlm\Client\Http\Transport;
use LiteLlm\Client\Internal\Json;
use LiteLlm\Client\Internal\SseDecoder;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/** @implements \IteratorAggregate<int, ChatChunk> */
final class ChatStream implements \IteratorAggregate
{
    private bool $started = false;
    private bool $closed = false;
    private ?string $requestId = null;

    public function __construct(private readonly Transport $transport, private readonly ResponseInterface $response)
    {
    }

    /** @return \Traversable<int, ChatChunk> */
    public function getIterator(): \Traversable
    {
        if ($this->started || $this->closed) {
            throw new \LogicException('A chat stream can only be consumed once and cannot be read after closing.');
        }
        $this->started = true;
        try {
            $this->transport->assertSuccess($this->response);
            $headers = $this->response->getHeaders(false);
            $this->requestId = $headers['x-request-id'][0] ?? $headers['x-litellm-call-id'][0] ?? null;
            $decoder = new SseDecoder();
            foreach ($this->transport->httpClient()->stream($this->response) as $chunk) {
                if ($this->isClosed()) {
                    return;
                }
                if ($chunk->isTimeout()) {
                    throw new TransportException('LiteLLM stream timed out.');
                }
                if ($chunk->isFirst()) {
                    continue;
                }
                $last = $chunk->isLast();
                foreach ($decoder->push($last ? '' : $chunk->getContent(), $last) as $data) {
                    if ($data === '[DONE]') {
                        return;
                    }
                    $value = Json::decode($data);
                    if (isset($value['error'])) {
                        throw new ApiException('LiteLLM Proxy returned an error inside the stream.', 200, $this->requestId, is_array($value['error']) ? $value['error'] : []);
                    }
                    yield new ChatChunk($value);
                    if ($this->isClosed()) {
                        return;
                    }
                }
            }
            throw new ProtocolException('LiteLLM stream ended without a [DONE] event.');
        } catch (TransportExceptionInterface $e) {
            throw new TransportException('Communication with LiteLLM Proxy failed during streaming.', 0, $e);
        } finally {
            $this->close();
        }
    }

    /** Available after the stream starts. */
    public function requestId(): ?string
    {
        return $this->requestId;
    }

    public function isClosed(): bool
    {
        return $this->closed;
    }

    public function close(): void
    {
        if (!$this->closed) {
            $this->closed = true;
            $this->response->cancel();
        }
    }

    public function __destruct()
    {
        $this->close();
    }
}
