<?php
// Football on TV in a country this week, with every channel showing each match and whether it is live.
// Run: TVG_KEY=tvg_live_... php examples/sport-on-tv.php GB football
// Docs: https://tvguideapi.com/documentation/events and https://tvguideapi.com/documentation/events-id-broadcasts
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
$events = $tvg->events(['country' => $argv[1] ?? 'GB', 'sport' => $argv[2] ?? 'football', 'days' => 7]);

foreach ($events as $e) {
    $channels = array_map(fn($b) => ($b['channel'] ?? $b['name'] ?? '') . (str_contains((string) ($b['kind'] ?? ''), 'live') ? ' (live)' : ''), $e['channels'] ?? $e['broadcasts'] ?? []);
    printf("%s  %-45s %-25s %s\n", substr($e['start'], 0, 16), $e['name'], $e['league'] ?? '', implode(', ', $channels));
}
