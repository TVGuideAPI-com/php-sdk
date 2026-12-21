<?php

declare(strict_types=1);

namespace TVGuideAPI\Exception;

/**
 * Any error the API answers with. ->errorCode is the API's own code (unauthorized, bad_request, unknown_parameter,
 * upgrade_required, not_found, rate_limited, quota_exceeded, too_many_at_once, server_error), ->status the HTTP status.
 */
class ApiException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status, public readonly string $errorCode, public readonly array $headers = [])
    {
        parent::__construct($message, $status);
    }

    /** Seconds the API asks you to wait before the next call (Retry-After), if it said. */
    public function retryAfter(): ?int { return isset($this->headers['retry-after']) ? (int) $this->headers['retry-after'] : null; }
}
