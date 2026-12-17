<?php

declare(strict_types=1);

namespace LiteLlm\Client;

use LiteLlm\Client\Chat\ChatResource;
use LiteLlm\Client\Embeddings\EmbeddingsResource;
use LiteLlm\Client\Models\ModelsResource;

interface LiteLlmClientInterface
{
    public function chat(): ChatResource;
    public function embeddings(): EmbeddingsResource;
    public function models(): ModelsResource;
}
