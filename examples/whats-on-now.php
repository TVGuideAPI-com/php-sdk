<?php
// What is on now on every channel in a country, in one call.
// Run: TVG_KEY=tvg_live_... php examples/whats-on-now.php GB
// Docs: https://tvguideapi.com/documentation/countries-country-now
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
$cc = $argv[1] ?? 'GB';

foreach ($tvg->countryNow($cc) as $row) {
    $now = $row['now'] ?? null;
    if (!$now) continue;
    printf("%-28s %-40s %3d%%  then %s\n", $row['name'] ?? $row['channel'], $now['title'], round(100 * ($now['progress'] ?? 0)), $row['next']['title'] ?? '');
}
