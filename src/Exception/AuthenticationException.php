<?php

declare(strict_types=1);

namespace TVGuideAPI\Exception;

/** The key is missing or not valid (401 unauthorized). Your keys are at https://tvguideapi.com/account */
final class AuthenticationException extends ApiException {}
