<?php

declare(strict_types=1);

namespace TVGuideAPI\Tests;

use PHPUnit\Framework\TestCase;
use TVGuideAPI\Client;
use TVGuideAPI\Exception\AuthenticationException;
use TVGuideAPI\Exception\UpgradeRequiredException;

final class ClientTest extends TestCase
{
    public function testCountryNowSendsKeyAndReadsData(): void
    {
        $t = new FakeTransport([[200, ['x-ratelimit-remaining' => '59'], '{"data":[{"channel":"ch_1","now":{"title":"EastEnders"}}],"meta":{"count":1}}']]);
        $r = (new Client('tvg_live_test', ['transport' => $t]))->countryNow('gb');
        $this->assertSame('https://api.tvguideapi.com/v1/countries/GB/now', $t->sent[0][1]);
        $this->assertContains('Authorization: Bearer tvg_live_test', $t->sent[0][2]);
        $this->assertSame('EastEnders', $r->data[0]['now']['title']);
        $this->assertSame(59, $r->rateLimit['remaining']);
    }

    public function testPaginateFollowsNext(): void
    {
        $t = new FakeTransport([
            [200, [], '{"data":[1,2],"meta":{"next":"c_2"}}'],
            [200, [], '{"data":[3],"meta":{"next":null}}'],
        ]);
        $all = iterator_to_array((new Client('k', ['transport' => $t]))->paginate('/v1/channels'), false);
        $this->assertSame([1, 2, 3], $all);
        $this->assertStringContainsString('cursor=c_2', $t->sent[1][1]);
    }

    public function testErrorsBecomeTypedExceptions(): void
    {
        $t = new FakeTransport([[401, [], '{"error":{"code":"unauthorized","message":"That key is not valid."}}']]);
        $this->expectException(AuthenticationException::class);
        (new Client('bad', ['transport' => $t]))->me();
    }

    public function testUpgradeRequired(): void
    {
        $t = new FakeTransport([[403, [], '{"error":{"code":"upgrade_required","message":"Today needs the Live plan."}}']]);
        $this->expectException(UpgradeRequiredException::class);
        (new Client('tvg_free_x', ['transport' => $t]))->countryNow('US');
    }

    public function testRetriesOn429(): void
    {
        $t = new FakeTransport([[429, ['retry-after' => '1'], '{"error":{"code":"rate_limited"}}'], [200, [], '{"data":{"plan":"live"},"meta":{}}']]);
        $r = (new Client('k', ['transport' => $t, 'retries' => 1]))->me();
        $this->assertSame('live', $r->data['plan']);
        $this->assertCount(2, $t->sent);
    }

    public function testWebhookSignature(): void
    {
        $body = '{"event":"listing.changed"}'; $t = time(); $secret = 'whsec_test';
        $header = 't=' . $t . ',v1=' . hash_hmac('sha256', $t . '.' . $body, $secret);
        $this->assertTrue(Client::verifyWebhook($body, $header, $secret));
        $this->assertFalse(Client::verifyWebhook($body . ' ', $header, $secret));
        $this->assertFalse(Client::verifyWebhook($body, 't=' . ($t - 3600) . ',v1=' . hash_hmac('sha256', ($t - 3600) . '.' . $body, $secret), $secret));
    }
}
