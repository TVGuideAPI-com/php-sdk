<?php

declare(strict_types=1);

namespace TVGuideAPI\Transport;

use TVGuideAPI\Exception\ApiException;

/** The default transport: PHP's cURL, HTTPS only, gzip accepted. */
final class CurlTransport implements TransportInterface
{
    public function __construct(private int $timeout = 30) {}

    public function send(string $method, string $url, array $headers, ?string $body): array
    {
        $resHeaders = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => function ($c, string $line) use (&$resHeaders) {
                $p = strpos($line, ':');
                if ($p !== false) $resHeaders[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                return strlen($line);
            },
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) throw new ApiException('Could not reach the API: ' . $err, 0, 'network', []);
        return [$status, $resHeaders, (string) $raw];
    }
}
