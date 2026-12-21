<?php

declare(strict_types=1);

namespace TVGuideAPI;

/**
 * One answer: data (the list or the object), meta (count, next cursor for paging, took_ms) and what your plan has left.
 * https://tvguideapi.com/documentation/paging
 */
final class Response implements \IteratorAggregate, \Countable
{
    /** @var array{limit: ?int, remaining: ?int, reset: ?int, quota_remaining: ?int} */
    public readonly array $rateLimit;

    public function __construct(
        public readonly mixed $data,
        public readonly array $meta,
        public readonly int $status,
        public readonly array $headers,
    ) {
        $n = fn(string $h) => isset($headers[$h]) && is_numeric($headers[$h]) ? (int) $headers[$h] : null;
        $this->rateLimit = ['limit' => $n('x-ratelimit-limit'), 'remaining' => $n('x-ratelimit-remaining'), 'reset' => $n('x-ratelimit-reset'), 'quota_remaining' => $n('x-quota-remaining')];
    }

    /** The cursor for the next page, or null on the last. */
    public function next(): ?string { $n = $this->meta['next'] ?? null; return is_string($n) && $n !== '' ? $n : null; }

    /** Answered from the API's cache (X-Cache: HIT). */
    public function cached(): bool { return strtoupper((string) ($this->headers['x-cache'] ?? '')) === 'HIT'; }

    public function getIterator(): \ArrayIterator { return new \ArrayIterator(is_array($this->data) && array_is_list($this->data) ? $this->data : [$this->data]); }

    public function count(): int { return is_array($this->data) && array_is_list($this->data) ? count($this->data) : ($this->data === null ? 0 : 1); }

    public function toArray(): array { return ['data' => $this->data, 'meta' => $this->meta]; }
}
