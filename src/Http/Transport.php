<?php

declare(strict_types=1);

namespace LiteLlm\Client\Http;

use LiteLlm\Client\Exception\ApiException;
use LiteLlm\Client\Exception\AuthenticationException;
use LiteLlm\Client\Exception\RateLimitException;
use LiteLlm\Client\Exception\ServerException;
use LiteLlm\Client\Exception\TransportException;
use LiteLlm\Client\Internal\Json;
use LiteLlm\Client\RequestOptions;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/** @internal */
final class Transport
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $baseUri,
        #[\SensitiveParameter] private readonly string $apiKey,
        private readonly float $timeout,
        private readonly float $maxDuration,
        private readonly ?LoggerInterface $logger = null,
    ) {
        $parts = parse_url($baseUri);
        if (
            $parts === false || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
        ) {
            throw new \InvalidArgumentException('Base URI must be an HTTP(S) URL without credentials, query or fragment.');
        }
        if ($apiKey === '' || strpbrk($apiKey, "\r\n") !== false) {
            throw new \InvalidArgumentException('API key must be non-empty and contain no line breaks.');
        }
        if ($timeout <= 0 || $maxDuration <= 0) {
            throw new \InvalidArgumentException('Timeouts must be positive.');
        }
    }

    /** @param array<string, mixed>|null $body */
    public function json(string $method, string $path, ?array $body, ?RequestOptions $options): TransportResult
    {
        $response = $this->request($method, $path, $body, $options);
        try {
            $this->assertSuccess($response);
            return new TransportResult(Json::decode($response->getContent(false)), $response->getHeaders(false));
        } catch (TransportExceptionInterface $e) {
            throw new TransportException('Communication with LiteLLM Proxy failed.', 0, $e);
        } finally {
            $response->cancel();
        }
    }

    /** @param array<string, mixed>|null $body */
    public function request(string $method, string $path, ?array $body, ?RequestOptions $options, bool $stream = false): ResponseInterface
    {
        $options ??= new RequestOptions();
        if ($body !== null && $options->metadata !== null) {
            $existing = $body['metadata'] ?? [];
            if (!is_array($existing)) {
                throw new \InvalidArgumentException('Request metadata must be an array.');
            }
            $body['metadata'] = array_replace($existing, $options->metadata);
        }
        $httpOptions = [
            'headers' => array_merge($options->headers, [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => $stream ? 'text/event-stream' : 'application/json',
            ]),
            'timeout' => $options->timeout ?? $this->timeout,
            'max_duration' => $options->maxDuration ?? $this->maxDuration,
            'max_redirects' => 0,
            'buffer' => !$stream,
        ];
        if ($body !== null) {
            $httpOptions['headers']['Content-Type'] = 'application/json';
            try {
                $httpOptions['body'] = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            } catch (\JsonException $e) {
                throw new \InvalidArgumentException('Request cannot be encoded as JSON.', 0, $e);
            }
        }
        $this->logger?->debug('LiteLLM request.', ['method' => $method, 'endpoint' => $path, 'stream' => $stream]);
        try {
            return $this->httpClient->request($method, rtrim($this->baseUri, '/') . '/' . $path, $httpOptions);
        } catch (TransportExceptionInterface $e) {
            throw new TransportException('Communication with LiteLLM Proxy failed.', 0, $e);
        }
    }

    public function httpClient(): HttpClientInterface
    {
        return $this->httpClient;
    }

    public function assertSuccess(ResponseInterface $response): void
    {
        $status = $response->getStatusCode();
        $headers = $response->getHeaders(false);
        $requestId = $headers['x-request-id'][0] ?? $headers['x-litellm-call-id'][0] ?? null;
        $this->logger?->debug('LiteLLM response.', ['status' => $status, 'request_id' => $requestId]);
        if ($status >= 200 && $status < 300) {
            return;
        }
        // Non-JSON errors (e.g. from a reverse proxy) must retain their HTTP status.
        $data = json_decode($response->getContent(false), true);
        $error = is_array($data) && is_array($data['error'] ?? null) ? $data['error'] : [];
        $class = match (true) {
            $status === 401 || $status === 403 => AuthenticationException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ServerException::class,
            default => ApiException::class,
        };
        // Upstream messages can echo prompts or secrets: retain them in error, not the exception message/log.
        throw new $class('LiteLLM Proxy returned HTTP ' . $status . '.', $status, $requestId, $error, $headers['retry-after'][0] ?? null);
    }
}
