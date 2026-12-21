<?php

declare(strict_types=1);

namespace TVGuideAPI\Exception;

/** No channel, show, episode or event has that id (404 not_found). */
final class NotFoundException extends ApiException {}
