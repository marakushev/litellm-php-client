<?php

declare(strict_types=1);

namespace LiteLlm\Client\Embeddings;

use LiteLlm\Client\Internal\Json;

final readonly class EmbeddingRequest
{
    /**
     * @param string|list<string> $input
     * @param array<string, mixed> $extra
     */
    public function __construct(
        public string|array $input,
        public ?string $model = null,
        public ?int $dimensions = null,
        public ?string $user = null,
        public array $extra = [],
    ) {
        if ($input === '' || $input === [] || (is_array($input) && !array_is_list($input))) {
            throw new \InvalidArgumentException('Embedding input must be a non-empty string or list of strings.');
        }
        if (is_array($input)) {
            foreach ($input as $text) {
                if (!is_string($text) || $text === '') {
                    throw new \InvalidArgumentException('Each embedding input must be a non-empty string.');
                }
            }
        }
        if ($dimensions !== null && $dimensions < 1) {
            throw new \InvalidArgumentException('Embedding dimensions must be positive.');
        }
        Json::validateExtra($extra, ['model', 'input', 'dimensions', 'user', 'encoding_format']);
    }

    /** @return array<string, mixed> */
    public function toArray(?string $defaultModel = null): array
    {
        $model = $this->model ?? $defaultModel;
        if ($model === null || trim($model) === '') {
            throw new \InvalidArgumentException('An embedding model is required.');
        }
        $data = ['model' => $model, 'input' => $this->input, 'encoding_format' => 'float'];
        if ($this->dimensions !== null) {
            $data['dimensions'] = $this->dimensions;
        }
        if ($this->user !== null) {
            $data['user'] = $this->user;
        }
        return $data + $this->extra;
    }
}
