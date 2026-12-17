<?php

declare(strict_types=1);

namespace LiteLlm\Client\Tests\Http;

use LiteLlm\Client\Internal\SseDecoder;
use PHPUnit\Framework\TestCase;

final class SseDecoderTest extends TestCase
{
    public function testMultilineDataCommentsAndAllLineEndings(): void
    {
        $decoder = new SseDecoder();
        $events = [];
        foreach (str_split(": comment\r\nevent: message\rdata: {\r\ndata: \"x\":1}\r\n\r\ndata: [DONE]\n\n") as $byte) {
            array_push($events, ...$decoder->push($byte));
        }
        array_push($events, ...$decoder->push('', true));
        self::assertSame(["{\n\"x\":1}", '[DONE]'], $events);
    }

    public function testFinalLineCanBeFlushedAtEof(): void
    {
        $decoder = new SseDecoder();
        self::assertSame([], $decoder->push('data: [DONE]'));
        self::assertSame(['[DONE]'], $decoder->push('', true));
    }
}
