<?php

declare(strict_types=1);

namespace TVGuideAPI\Tests;

use TVGuideAPI\Transport\TransportInterface;

final class FakeTransport implements TransportInterface
{
    /** @var list<array{0: string, 1: string, 2: list<string>, 3: ?string}> */
    public array $sent = [];

    /** @param list<array{0: int, 1: array<string, string>, 2: string}> $answers */
    public function __construct(private array $answers) {}

    public function send(string $method, string $url, array $headers, ?string $body): array
    {
        $this->sent[] = [$method, $url, $headers, $body];
        return array_shift($this->answers) ?? [500, [], '{}'];
    }
}
