<?php

declare(strict_types=1);

namespace TVGuideAPI\Exception;

/** Too many calls a minute, at once, or this day or month (429 rate_limited, quota_exceeded, too_many_at_once); see retryAfter(). */
final class RateLimitException extends ApiException {}
