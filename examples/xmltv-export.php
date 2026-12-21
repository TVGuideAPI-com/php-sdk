<?php
// A whole country as an XMLTV file for Kodi, Plex, Jellyfin, TiviMate or any IPTV player.
// Run: TVG_KEY=tvg_live_... php examples/xmltv-export.php GB guide.xml
// Docs: https://tvguideapi.com/documentation/xmltv
require __DIR__ . '/../vendor/autoload.php';

$tvg = new TVGuideAPI\Client(getenv('TVG_KEY') ?: '', ['timeout' => 120]);
$xml = $tvg->xmltv(['country' => $argv[1] ?? 'GB', 'days' => 7]);
file_put_contents($argv[2] ?? 'guide.xml', $xml);
echo 'Saved ', strlen($xml), " bytes\n";
