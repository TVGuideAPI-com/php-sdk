<?php
// A channel's past schedules from the archive, back to 2010 where held (Archive plan).
// Run: TVG_KEY=tvg_archive_... php examples/archive-history.php ch_32gwq228 2015-12-24 2015-12-26
// Docs: https://tvguideapi.com/documentation/channels-id-history
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '');
[$id, $from, $to] = [$argv[1] ?? 'ch_32gwq228', $argv[2] ?? '2015-12-24', $argv[3] ?? '2015-12-26'];

// any window of up to 31 days; long answers come in pages, paginate() follows them
foreach ($tvg->paginate('/v1/channels/' . $id . '/history', ['from' => $from, 'to' => $to]) as $slot) {
    echo $slot['start'], '  ', $slot['title'], "\n";
}
