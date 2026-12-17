<?php

declare(strict_types=1);

namespace LiteLlm\Client\Internal;

use LiteLlm\Client\Exception\ProtocolException;

/** @internal */
final class Json
{
    /** @return array<string, mixed> */
    public static function decode(string $json): array
    {
        try {
            $value = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ProtocolException('Proxy returned invalid JSON.', 0, $e);
        }
        if (!is_array($value) || !str_starts_with(ltrim($json), '{')) {
            throw new ProtocolException('Expected a JSON object from the proxy.');
        }
        return $value;
    }

    /**
     * @param array<string, mixed> $extra
     * @param list<string> $reserved
     */
    public static function validateExtra(array $extra, array $reserved): void
    {
        if (array_intersect(array_keys($extra), $reserved) !== []) {
            throw new \InvalidArgumentException('Extra parameters cannot override typed request fields.');
        }
    }
}
