<?php
// Prime time tonight on every channel in a country, from 8 pm local time.
// Run: TVG_KEY=tvg_live_... php examples/tonight-grid.php US 20
// Docs: https://tvguideapi.com/documentation/countries-country-tonight
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
$r = $tvg->countryTonight($argv[1] ?? 'US', (int) ($argv[2] ?? 20));

foreach ($r as $channel) {
    echo $channel['name'] ?? $channel['channel'], "\n";
    foreach (array_slice($channel['slots'] ?? [], 0, 4) as $slot) {
        // every time in the API is UTC; show it in the viewer's zone
        $local = (new DateTimeImmutable($slot['start']))->setTimezone(new DateTimeZone('America/New_York'));
        echo '  ', $local->format('H:i'), '  ', $slot['title'], "\n";
    }
}
