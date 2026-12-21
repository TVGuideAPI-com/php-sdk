<?php
// Your plan, what is left of it, and how each error comes back.
// Docs: https://tvguideapi.com/documentation/me and https://tvguideapi.com/documentation/usage
require __DIR__ . '/../vendor/autoload.php';

use TVGuideAPI\Exception\{AuthenticationException, UpgradeRequiredException, RateLimitException, NotFoundException, ApiException};

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
try {
    $u = $tvg->usage();
    echo 'Calls today: ', $u->data[0]['calls_today'] ?? '?', ', left this minute: ', $u->rateLimit['remaining'] ?? '?', "\n";
    $tvg->countryNow('GB');
} catch (AuthenticationException $e) {
    echo "Key missing or not valid: https://tvguideapi.com/account\n";
} catch (UpgradeRequiredException $e) {
    echo "Today and the days ahead need a paid plan: https://tvguideapi.com/pricing\n";
} catch (RateLimitException $e) {
    echo 'Slow down, try again in ', $e->retryAfter() ?? 60, " s\n";
} catch (NotFoundException $e) {
    echo $e->getMessage(), "\n";
} catch (ApiException $e) {
    echo $e->errorCode, ': ', $e->getMessage(), "\n";
}
