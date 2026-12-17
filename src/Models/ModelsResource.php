<?php

declare(strict_types=1);

namespace LiteLlm\Client\Models;

use LiteLlm\Client\Http\Transport;
use LiteLlm\Client\RequestOptions;

final readonly class ModelsResource
{
    public function __construct(private Transport $transport)
    {
    }

    public function list(?RequestOptions $options = null): ModelList
    {
        $result = $this->transport->json('GET', 'models', null, $options);
        return new ModelList($result->data, $result->requestId(), $result->headers);
    }
}
