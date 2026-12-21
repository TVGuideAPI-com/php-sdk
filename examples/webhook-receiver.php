<?php
// Receive webhook calls and check each one is ours before acting on it.
// Put this behind a URL, register it with createWebhook(), and keep the secret it gives you.
// Docs: https://tvguideapi.com/documentation/webhooks and https://tvguideapi.com/documentation/webhook-events
require __DIR__ . '/../vendor/autoload.php';

$raw = (string) file_get_contents('php://input');
$ok = TVGuideAPI\Client::verifyWebhook($raw, $_SERVER['HTTP_X_TVG_SIGNATURE'] ?? '', getenv('TVG_WEBHOOK_SECRET') ?: '');
if (!$ok) { http_response_code(401); exit; }

$event = json_decode($raw, true);
error_log('TV Guide API: ' . ($_SERVER['HTTP_X_TVG_EVENT'] ?? 'event') . ' ' . json_encode($event['data'] ?? []));
http_response_code(204);
