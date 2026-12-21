<?php

declare(strict_types=1);

namespace TVGuideAPI;

use Generator;
use TVGuideAPI\Exception\ApiException;
use TVGuideAPI\Exception\AuthenticationException;
use TVGuideAPI\Exception\NotFoundException;
use TVGuideAPI\Exception\RateLimitException;
use TVGuideAPI\Exception\UpgradeRequiredException;
use TVGuideAPI\Exception\ValidationException;
use TVGuideAPI\Transport\CurlTransport;
use TVGuideAPI\Transport\TransportInterface;

/**
 * The TV Guide API client.
 *
 *   $tvg = new \TVGuideAPI\Client(getenv('TVG_KEY'));
 *   foreach ($tvg->countryNow('GB')->data as $row) echo $row['channel'], ' ', $row['now']['title'] ?? '', "\n";
 *
 * Every method returns a Response: ->data is the answer, ->meta the paging and timing, ->rateLimit what is left.
 * Every time in an answer is UTC. Full reference: https://tvguideapi.com/documentation
 */
final class Client
{
    public const VERSION = '1.0.0';
    public const BASE_URL = 'https://api.tvguideapi.com';

    private string $apiKey;
    private string $baseUrl;
    private int $retries;
    private TransportInterface $transport;

    /**
     * @param string $apiKey  your key, tvg_free_..., tvg_live_... and so on (https://tvguideapi.com/account)
     * @param array{base_url?: string, timeout?: int, retries?: int, transport?: TransportInterface} $options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (trim($apiKey) === '') {
            throw new \InvalidArgumentException('An API key is needed: get a free one at https://tvguideapi.com/account');
        }
        $this->apiKey = trim($apiKey);
        $this->baseUrl = rtrim($options['base_url'] ?? self::BASE_URL, '/');
        $this->retries = max(0, (int) ($options['retries'] ?? 2));
        $this->transport = $options['transport'] ?? new CurlTransport((int) ($options['timeout'] ?? 30));
    }

    // ---------------------------------------------------------------- channels

    /** Every channel, filtered by country, category or logo. https://tvguideapi.com/documentation/channels */
    public function channels(array $params = []): Response { return $this->get('/v1/channels', $params); }

    /** Find a channel by name. https://tvguideapi.com/documentation/channels-search */
    public function searchChannels(string $q, array $params = []): Response { return $this->get('/v1/channels/search', ['q' => $q] + $params); }

    /** One channel. https://tvguideapi.com/documentation/channels-id */
    public function channel(string $id, array $params = []): Response { return $this->get('/v1/channels/' . rawurlencode($id), $params); }

    /** A channel's day, slot by slot. https://tvguideapi.com/documentation/channels-id-schedule */
    public function schedule(string $id, ?string $date = null, array $params = []): Response
    {
        return $this->get('/v1/channels/' . rawurlencode($id) . '/schedule', array_filter(['date' => $date]) + $params);
    }

    /** What is on now on a channel, and what comes next. https://tvguideapi.com/documentation/channels-id-now */
    public function channelNow(string $id, array $params = []): Response { return $this->get('/v1/channels/' . rawurlencode($id) . '/now', $params); }

    /** The next programmes on a channel. https://tvguideapi.com/documentation/channels-id-next */
    public function channelNext(string $id, int $count = 3): Response { return $this->get('/v1/channels/' . rawurlencode($id) . '/next', ['count' => $count]); }

    /** Where to watch a channel free (official players and FAST). https://tvguideapi.com/documentation/channels-id-free-view */
    public function freeView(string $id): Response { return $this->get('/v1/channels/' . rawurlencode($id) . '/free-view'); }

    /** A channel's past schedules, any window up to 31 days (Archive plan). https://tvguideapi.com/documentation/channels-id-history */
    public function history(string $id, string $from, string $to, array $params = []): Response
    {
        return $this->get('/v1/channels/' . rawurlencode($id) . '/history', ['from' => $from, 'to' => $to] + $params);
    }

    // --------------------------------------------------------------- countries

    /** Every country, with its channel counts. https://tvguideapi.com/documentation/countries */
    public function countries(): Response { return $this->get('/v1/countries'); }

    /** One country and how full its data is. https://tvguideapi.com/documentation/countries-country */
    public function country(string $cc): Response { return $this->get('/v1/countries/' . $this->cc($cc)); }

    /** Every channel in a country, in its guides' order. https://tvguideapi.com/documentation/countries-country-channels */
    public function countryChannels(string $cc, array $params = []): Response { return $this->get('/v1/countries/' . $this->cc($cc) . '/channels', $params); }

    /** What is on now on every channel in a country. https://tvguideapi.com/documentation/countries-country-now */
    public function countryNow(string $cc, array $params = []): Response { return $this->get('/v1/countries/' . $this->cc($cc) . '/now', $params); }

    /** Prime time tonight on every channel in a country. https://tvguideapi.com/documentation/countries-country-tonight */
    public function countryTonight(string $cc, ?int $fromHour = null, array $params = []): Response
    {
        return $this->get('/v1/countries/' . $this->cc($cc) . '/tonight', array_filter(['from_hour' => $fromHour], fn($v) => $v !== null) + $params);
    }

    /** How full a country's data is on a day. https://tvguideapi.com/documentation/countries-country-coverage */
    public function countryCoverage(string $cc, ?string $date = null): Response { return $this->get('/v1/countries/' . $this->cc($cc) . '/coverage', array_filter(['date' => $date])); }

    // ------------------------------------------------------------ the guide

    /** A guide grid for up to 50 channels, or a whole country. https://tvguideapi.com/documentation/guide */
    public function guide(array $params): Response { return $this->get('/v1/guide', $params); }

    /** What is on now across channels or countries. https://tvguideapi.com/documentation/now */
    public function now(array $params = []): Response { return $this->get('/v1/now', $params); }

    /** What comes next across channels or countries. https://tvguideapi.com/documentation/next */
    public function next(array $params = []): Response { return $this->get('/v1/next', $params); }

    /** One programme slot. https://tvguideapi.com/documentation/listings-id */
    public function listing(string $id): Response { return $this->get('/v1/listings/' . rawurlencode($id)); }

    /** Search the listings by words. https://tvguideapi.com/documentation/listings-search */
    public function searchListings(string $q, array $params = []): Response { return $this->get('/v1/listings/search', ['q' => $q] + $params); }

    /** New series and season premieres. https://tvguideapi.com/documentation/premieres */
    public function premieres(array $params = []): Response { return $this->get('/v1/premieres', $params); }

    /** Programmes airing live. https://tvguideapi.com/documentation/live */
    public function live(array $params = []): Response { return $this->get('/v1/live', $params); }

    /** Every listing that moved, appeared or went since a time. https://tvguideapi.com/documentation/changes */
    public function changes(string $since, array $params = []): Response { return $this->get('/v1/changes', ['since' => $since] + $params); }

    /** The nightly bulk files (Complete plan). https://tvguideapi.com/documentation/exports */
    public function exports(array $params = []): Response { return $this->get('/v1/exports', $params); }

    /** Download one nightly bulk file to a path. https://tvguideapi.com/documentation/exports-day-file */
    public function downloadExport(string $day, string $file, string $saveTo): int
    {
        $body = $this->raw('/v1/exports/' . rawurlencode($day) . '/' . rawurlencode($file));
        if (file_put_contents($saveTo, $body) === false) throw new \RuntimeException('Could not write ' . $saveTo);
        return strlen($body);
    }

    /** A country or a set of channels as an XMLTV file, returned as text. https://tvguideapi.com/documentation/xmltv */
    public function xmltv(array $params): string { return $this->raw('/v1/xmltv', $params); }

    // -------------------------------------------------------- shows and episodes

    /** Find a show by name. https://tvguideapi.com/documentation/shows-search */
    public function searchShows(string $q, array $params = []): Response { return $this->get('/v1/shows/search', ['q' => $q] + $params); }

    /** One show. https://tvguideapi.com/documentation/shows-id */
    public function show(string $id): Response { return $this->get('/v1/shows/' . rawurlencode($id)); }

    /** A show's episodes. https://tvguideapi.com/documentation/shows-id-episodes */
    public function showEpisodes(string $id, array $params = []): Response { return $this->get('/v1/shows/' . rawurlencode($id) . '/episodes', $params); }

    /** A show's cast. https://tvguideapi.com/documentation/shows-id-cast */
    public function showCast(string $id): Response { return $this->get('/v1/shows/' . rawurlencode($id) . '/cast'); }

    /** Where and when a show airs next. https://tvguideapi.com/documentation/shows-id-airings */
    public function showAirings(string $id, array $params = []): Response { return $this->get('/v1/shows/' . rawurlencode($id) . '/airings', $params); }

    /** Every past airing of a show (Archive plan). https://tvguideapi.com/documentation/shows-id-history */
    public function showHistory(string $id, array $params = []): Response { return $this->get('/v1/shows/' . rawurlencode($id) . '/history', $params); }

    /** One episode. https://tvguideapi.com/documentation/episodes-id */
    public function episode(string $id): Response { return $this->get('/v1/episodes/' . rawurlencode($id)); }

    /** Where and when an episode airs. https://tvguideapi.com/documentation/episodes-id-airings */
    public function episodeAirings(string $id, array $params = []): Response { return $this->get('/v1/episodes/' . rawurlencode($id) . '/airings', $params); }

    /** Streaming services. https://tvguideapi.com/documentation/streaming */
    public function streaming(array $params = []): Response { return $this->get('/v1/streaming', $params); }

    /** TV networks. https://tvguideapi.com/documentation/networks */
    public function networks(array $params = []): Response { return $this->get('/v1/networks', $params); }

    /** A network's shows. https://tvguideapi.com/documentation/networks-id-shows */
    public function networkShows(string $id, array $params = []): Response { return $this->get('/v1/networks/' . rawurlencode($id) . '/shows', $params); }

    // ------------------------------------------------------------------ sport

    /** The sports held. https://tvguideapi.com/documentation/sports */
    public function sports(): Response { return $this->get('/v1/sports'); }

    /** Leagues and competitions. https://tvguideapi.com/documentation/leagues */
    public function leagues(array $params = []): Response { return $this->get('/v1/leagues', $params); }

    /** A league's events. https://tvguideapi.com/documentation/leagues-id-events */
    public function leagueEvents(string $id, array $params = []): Response { return $this->get('/v1/leagues/' . rawurlencode($id) . '/events', $params); }

    /** Sport on TV by sport, league, country and day. https://tvguideapi.com/documentation/events */
    public function events(array $params = []): Response { return $this->get('/v1/events', $params); }

    /** One event. https://tvguideapi.com/documentation/events-id */
    public function event(string $id): Response { return $this->get('/v1/events/' . rawurlencode($id)); }

    /** Every channel showing an event, by country, live or not. https://tvguideapi.com/documentation/events-id-broadcasts */
    public function eventBroadcasts(string $id, array $params = []): Response { return $this->get('/v1/events/' . rawurlencode($id) . '/broadcasts', $params); }

    /** Events on now. https://tvguideapi.com/documentation/events-live */
    public function liveEvents(array $params = []): Response { return $this->get('/v1/events/live', $params); }

    /** Events coming up. https://tvguideapi.com/documentation/events-upcoming */
    public function upcomingEvents(array $params = []): Response { return $this->get('/v1/events/upcoming', $params); }

    /** Later showings of an event. https://tvguideapi.com/documentation/events-id-replays */
    public function eventReplays(string $id): Response { return $this->get('/v1/events/' . rawurlencode($id) . '/replays'); }

    /** A team's events. https://tvguideapi.com/documentation/teams-id-events */
    public function teamEvents(string $id, array $params = []): Response { return $this->get('/v1/teams/' . rawurlencode($id) . '/events', $params); }

    /** Who holds the rights to a competition, by country and season. https://tvguideapi.com/documentation/rights */
    public function rights(string $competition, array $params = []): Response { return $this->get('/v1/rights', ['competition' => $competition] + $params); }

    /** For bars and venues: what to show tonight, live first. https://tvguideapi.com/documentation/venue-tonight */
    public function venueTonight(string $country, array $params = []): Response { return $this->get('/v1/venue/tonight', ['country' => $country] + $params); }

    /** For bars and venues: the week ahead. https://tvguideapi.com/documentation/venue-week */
    public function venueWeek(string $country, array $params = []): Response { return $this->get('/v1/venue/week', ['country' => $country] + $params); }

    // -------------------------------------------------------- account and meta

    /** Your key and plan. https://tvguideapi.com/documentation/me */
    public function me(): Response { return $this->get('/v1/me'); }

    /** Your calls today and this month, and your limits. https://tvguideapi.com/documentation/usage */
    public function usage(array $params = []): Response { return $this->get('/v1/usage', $params); }

    /** The API's own status and the freshness of every source. https://tvguideapi.com/documentation/status */
    public function status(): Response { return $this->get('/v1/status'); }

    /** Field fill by country. https://tvguideapi.com/documentation/fields */
    public function fields(array $params = []): Response { return $this->get('/v1/fields', $params); }

    /** The sources with their licences. https://tvguideapi.com/documentation/sources */
    public function sources(): Response { return $this->get('/v1/sources'); }

    // --------------------------------------------------------------- webhooks

    /** Your webhooks. https://tvguideapi.com/documentation/webhooks */
    public function webhooks(): Response { return $this->get('/v1/webhooks'); }

    /** Register a webhook. https://tvguideapi.com/documentation/post-webhooks */
    public function createWebhook(string $url, array $events, array $filter): Response
    {
        return $this->request('POST', '/v1/webhooks', [], ['url' => $url, 'events' => $events, 'filter' => $filter]);
    }

    /** One webhook. https://tvguideapi.com/documentation/webhooks-id */
    public function webhook(string $id): Response { return $this->get('/v1/webhooks/' . rawurlencode($id)); }

    /** Remove a webhook. https://tvguideapi.com/documentation/delete-webhooks-id */
    public function deleteWebhook(string $id): Response { return $this->request('DELETE', '/v1/webhooks/' . rawurlencode($id)); }

    /** Send a test call to a webhook. https://tvguideapi.com/documentation/post-webhooks-id-test */
    public function testWebhook(string $id): Response { return $this->request('POST', '/v1/webhooks/' . rawurlencode($id) . '/test'); }

    /**
     * Check a webhook call is ours. Each call carries X-TVG-Signature: t=<unix time>,v1=<hex>, the HMAC-SHA256 of
     * "<t>.<raw body>" with your webhook's secret. Calls older than $toleranceS are refused, so a copied call cannot be
     * sent again later. https://tvguideapi.com/documentation/webhook-events
     */
    public static function verifyWebhook(string $rawBody, string $signatureHeader, string $secret, int $toleranceS = 300): bool
    {
        $parts = [];
        foreach (explode(',', $signatureHeader) as $kv) { [$k, $v] = array_pad(explode('=', trim($kv), 2), 2, ''); $parts[$k] = $v; }
        $t = (int) ($parts['t'] ?? 0); $v1 = (string) ($parts['v1'] ?? '');
        if ($t <= 0 || $v1 === '' || abs(time() - $t) > $toleranceS) return false;
        return hash_equals(hash_hmac('sha256', $t . '.' . $rawBody, $secret), $v1);
    }

    // ------------------------------------------------------------- the plumbing

    /** Any GET path, for an endpoint this version has no method for yet. */
    public function get(string $path, array $params = []): Response { return $this->request('GET', $path, $params); }

    /**
     * Every item across every page, following meta.next. https://tvguideapi.com/documentation/paging
     *
     *   foreach ($tvg->paginate('/v1/countries/GB/channels') as $channel) { ... }
     *
     * @return Generator<int, array>
     */
    public function paginate(string $path, array $params = [], int $maxPages = 1000): Generator
    {
        $cursor = null;
        for ($page = 0; $page < $maxPages; $page++) {
            $r = $this->get($path, $params + ($cursor !== null ? ['cursor' => $cursor] : []));
            foreach ((array) $r->data as $item) yield $item;
            $cursor = $r->meta['next'] ?? null;
            if ($cursor === null || $cursor === '') return;
        }
    }

    public function request(string $method, string $path, array $query = [], ?array $body = null): Response
    {
        [$status, $headers, $raw] = $this->send($method, $path, $query, $body);
        $json = json_decode($raw, true);
        if (!is_array($json)) throw new ApiException('The answer was not JSON (HTTP ' . $status . ')', $status, 'bad_answer', $headers);
        return new Response($json['data'] ?? null, (array) ($json['meta'] ?? []), $status, $headers);
    }

    /** The body as text (XMLTV, bulk files). */
    public function raw(string $path, array $query = []): string
    {
        return $this->send('GET', $path, $query, null)[2];
    }

    /** @return array{0: int, 1: array<string, string>, 2: string} */
    private function send(string $method, string $path, array $query, ?array $body): array
    {
        $query = array_map(fn($v) => is_bool($v) ? ($v ? 'true' : 'false') : (is_array($v) ? implode(',', $v) : $v), array_filter($query, fn($v) => $v !== null));
        $url = $this->baseUrl . $path . ($query ? '?' . http_build_query($query) : '');
        $hdr = ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json', 'User-Agent: tvguideapi-php/' . self::VERSION . ' (PHP ' . PHP_VERSION . ')'];
        $payload = null;
        if ($body !== null) { $hdr[] = 'Content-Type: application/json'; $payload = (string) json_encode($body, JSON_UNESCAPED_SLASHES); }
        for ($try = 0; ; $try++) {
            [$status, $headers, $raw] = $this->transport->send($method, $url, $hdr, $payload);
            // a 429 or a 5xx is tried again, after the time the API asks for (Retry-After), up to $retries times
            if (($status === 429 || $status >= 500) && $try < $this->retries) {
                $wait = (int) ($headers['retry-after'] ?? 0);
                usleep(1000000 * max(1, min(30, $wait ?: 2 ** $try)));
                continue;
            }
            break;
        }
        if ($status >= 400) $this->fail($status, $headers, $raw);
        return [$status, $headers, $raw];
    }

    /** The error codes the API sends: https://tvguideapi.com/documentation */
    private function fail(int $status, array $headers, string $raw): never
    {
        $j = json_decode($raw, true);
        $err = is_array($j) ? ($j['error'] ?? $j) : [];
        $code = is_array($err) ? (string) ($err['code'] ?? '') : (string) $err;
        $msg = is_array($err) ? (string) ($err['message'] ?? $err['detail'] ?? '') : '';
        $msg = $msg !== '' ? $msg : 'HTTP ' . $status;
        throw match (true) {
            $status === 401 || $code === 'unauthorized' => new AuthenticationException($msg, $status, $code ?: 'unauthorized', $headers),
            $code === 'upgrade_required' || $status === 402 => new UpgradeRequiredException($msg, $status, $code ?: 'upgrade_required', $headers),
            $status === 404 || $code === 'not_found' => new NotFoundException($msg, $status, $code ?: 'not_found', $headers),
            $status === 429 || in_array($code, ['rate_limited', 'quota_exceeded', 'too_many_at_once'], true) => new RateLimitException($msg, $status, $code ?: 'rate_limited', $headers),
            $status === 400 || $status === 422 || in_array($code, ['bad_request', 'unknown_parameter'], true) => new ValidationException($msg, $status, $code ?: 'bad_request', $headers),
            default => new ApiException($msg, $status, $code ?: 'server_error', $headers),
        };
    }

    private function cc(string $cc): string
    {
        $cc = strtoupper(trim($cc));
        if (!preg_match('/^[A-Z]{2}$/', $cc)) throw new \InvalidArgumentException('A country is its two-letter ISO code, such as GB or US');
        return $cc;
    }
}
