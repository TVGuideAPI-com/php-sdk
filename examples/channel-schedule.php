<?php
// One channel's day, slot by slot, with the series and episode where matched.
// Run: TVG_KEY=tvg_free_... php examples/channel-schedule.php "BBC One"
// Docs: https://tvguideapi.com/documentation/channels-search and https://tvguideapi.com/documentation/channels-id-schedule
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
$found = $tvg->searchChannels($argv[1] ?? 'BBC One', ['country' => 'GB']);
$id = $found->data[0]['id'] ?? null;
if (!$id) exit("No channel found\n");

// the free key reads yesterday; the paid plans read today and the days ahead
$day = gmdate('Y-m-d', time() - 86400);
foreach ($tvg->schedule($id, $day, ['tz' => 'Europe/London']) as $slot) {
    $ep = $slot['episode'] ?? null;
    printf("%s  %-40s %s\n", substr($slot['start'], 11, 5), $slot['title'], $ep ? sprintf('S%02dE%02d %s', $ep['season'] ?? 0, $ep['number'] ?? 0, $ep['name'] ?? '') : '');
}
