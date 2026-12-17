# LiteLLM PHP client

Standalone PHP 8.2+ client for LiteLLM Proxy. Namespace: `LiteLlm\Client`.

Supports typed chat completions, unbuffered SSE streaming, tools, JSON Schema parameters, image inputs, embeddings and model listing. Uses Symfony HttpClient without requiring the Symfony framework. No automatic retries or tool execution.

```php
use LiteLlm\Client\Chat\ChatRequest;
use LiteLlm\Client\Chat\Message;
use LiteLlm\Client\LiteLlmClient;

$client = new LiteLlmClient('http://localhost:4000/v1', $_ENV['LITELLM_API_KEY']);
$response = $client->chat()->create(new ChatRequest([Message::user('Hello')], model: 'assistant'));
echo $response->firstChoice()->message->text() ?? '';
```

See the [repository README](https://github.com/marakushev/litellm-php/blob/v0.1.0/README.md) for local Composer path installation. The complete documentation is distributed in `docs/` in release archives. MIT licensed. This is an independent community project.

## Installation

```sh
composer require litellm-php/client:^0.1
```

Development and issue tracking take place in the [main repository](https://github.com/marakushev/litellm-php).
