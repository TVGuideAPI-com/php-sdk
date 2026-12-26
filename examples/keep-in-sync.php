<?php
// Keep your own copy of the guide in step: every listing that moved, appeared or went since your last run.
// Run every few minutes from cron: TVG_KEY=tvg_live_... php examples/keep-in-sync.php
// Docs: https://tvguideapi.com/documentation/changes
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
$state = __DIR__ . '/.last-sync';
$since = is_file($state) ? trim((string) file_get_contents($state)) : gmdate('Y-m-d\TH:i:s\Z', time() - 3600);
$started = gmdate('Y-m-d\TH:i:s\Z');

foreach ($tvg->paginate('/v1/changes', ['since' => $since, 'country' => 'GB']) as $change) {
    // apply $change to your own store: added, removed, moved or changed
    echo $change['op'], '  ', $change['title'] ?? '', "\n";
}
file_put_contents($state, $started);
