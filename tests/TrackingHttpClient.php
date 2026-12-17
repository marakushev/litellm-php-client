<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class TrackingHttpClient extends MockHttpClient
{
    public ?ResponseInterface $lastResponse = null;

    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        return $this->lastResponse = parent::request($method, $url, $options);
    }
}
