<?php

declare(strict_types=1);

namespace LiteLlm\Client\Internal;

use LiteLlm\Client\Exception\ProtocolException;

/** Incremental SSE framing, independent of HTTP chunk and UTF-8 character boundaries. @internal */
final class SseDecoder
{
    private string $buffer = '';
    /** @var list<string> */
    private array $data = [];
    private int $eventBytes = 0;

    /** @return list<string> */
    public function push(string $bytes, bool $end = false): array
    {
        $this->buffer .= $bytes;
        $events = [];
        while (preg_match('/[\r\n]/', $this->buffer, $match, PREG_OFFSET_CAPTURE)) {
            $position = $match[0][1];
            $separator = $match[0][0];
            if ($separator === "\r" && $position === strlen($this->buffer) - 1 && !$end) {
                break;
            }
            $length = $separator === "\r" && substr($this->buffer, $position, 2) === "\r\n" ? 2 : 1;
            $line = substr($this->buffer, 0, $position);
            $this->buffer = substr($this->buffer, $position + $length);
            $this->line($line, $events);
        }
        if (strlen($this->buffer) + $this->eventBytes > 8 * 1024 * 1024) {
            throw new ProtocolException('SSE event exceeds the 8 MiB limit.');
        }
        if ($end) {
            if ($this->buffer !== '') {
                $this->line($this->buffer, $events);
                $this->buffer = '';
            }
            $this->line('', $events);
        }
        return $events;
    }

    /** @param list<string> $events */
    private function line(string $line, array &$events): void
    {
        if ($line === '') {
            if ($this->data !== []) {
                $events[] = implode("\n", $this->data);
            }
            $this->data = [];
            $this->eventBytes = 0;
            return;
        }
        if (str_starts_with($line, 'data:')) {
            $value = substr($line, 5);
            $this->data[] = str_starts_with($value, ' ') ? substr($value, 1) : $value;
            $this->eventBytes += strlen($value);
            if ($this->eventBytes > 8 * 1024 * 1024) {
                throw new ProtocolException('SSE event exceeds the 8 MiB limit.');
            }
        } elseif ($line === 'data') {
            $this->data[] = '';
        }
    }
}
