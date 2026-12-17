<?php

declare(strict_types=1);

namespace LiteLlm\Client\Internal;

use LiteLlm\Client\Exception\ProtocolException;

/** @internal */
final class Payload
{
    /** @param array<string, mixed> $data */
    public static function string(array $data, string $key): string
    {
        if (!isset($data[$key]) || !is_string($data[$key])) {
            throw new ProtocolException('Missing or invalid response field: ' . $key);
        }
        return $data[$key];
    }

    /**
     * @param array<string, mixed> $data
     * @return list<array<string, mixed>>
     */
    public static function objects(array $data, string $key): array
    {
        $items = $data[$key] ?? null;
        if (!is_array($items) || !array_is_list($items)) {
            throw new ProtocolException('Missing or invalid response list: ' . $key);
        }
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new ProtocolException('Invalid object in response list: ' . $key);
            }
        }
        return $items;
    }
}
