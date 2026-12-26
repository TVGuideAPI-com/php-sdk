<?php
// Football on TV in a country this week, with every channel that shows each match live.
// Run: TVG_KEY=tvg_live_... php examples/sport-on-tv.php GB football
// Docs: https://tvguideapi.com/documentation/events and https://tvguideapi.com/documentation/events-id-broadcasts
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
$week = ['from' => gmdate('Y-m-d'), 'to' => gmdate('Y-m-d', time() + 7 * 86400)];
$events = $tvg->paginate('/v1/events', ['country' => $argv[1] ?? 'GB', 'sport' => $argv[2] ?? 'football', 'include' => 'broadcasts'] + $week);

foreach ($events as $e) {
    $live = array_filter($e['broadcasts'] ?? [], fn($b) => ($b['status'] ?? '') === 'live');
    printf("%s  %-45s %-25s %s\n", substr($e['start'], 0, 16), $e['name'], $e['league']['name'] ?? '', implode(', ', array_unique(array_column($live, 'channel_name'))));
}
