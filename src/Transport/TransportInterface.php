<?php

declare(strict_types=1);

namespace TVGuideAPI\Transport;

/** Sends one HTTP request. Swap it for your own (Guzzle, a PSR-18 client, a test double). */
interface TransportInterface
{
    /**
     * @param list<string> $headers "Name: value" lines
     * @return array{0: int, 1: array<string, string>, 2: string} status, headers (lower-case names), body
     */
    public function send(string $method, string $url, array $headers, ?string $body): array;
}
