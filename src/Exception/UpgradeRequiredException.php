<?php

declare(strict_types=1);

namespace TVGuideAPI\Exception;

/** The call needs a higher plan (403 upgrade_required). Plans: https://tvguideapi.com/pricing */
final class UpgradeRequiredException extends ApiException {}
