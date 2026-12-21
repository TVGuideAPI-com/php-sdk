<?php

declare(strict_types=1);

namespace TVGuideAPI\Exception;

/** A parameter is wrong or unknown (400 bad_request, unknown_parameter). */
final class ValidationException extends ApiException {}
