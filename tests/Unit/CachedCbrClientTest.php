<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cache\RedisCache;
use App\Currency\CachedCbrClient;
use App\Currency\RatesClientInterface;
use DateTime;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CachedCbrClientTest extends TestCase
{
    private RatesClientInterface&MockObject $inner;
    private RedisCache&MockObject $cache;
    private CachedCbrClient $client;

    protected function setUp(): void
    {
        $this->inner = $this->createMock(RatesClientInterface::class);
        $this->cache = $this->createMock(RedisCache::class);
        $this->client = new CachedCbrClient($this->inner, $this->cache);
    }

    public function testCacheHitSkipsInnerClient(): void
    {
        $cached = ['USD' => ['rate' => 90.4]];

        $this->cache->method('get')->willReturn($cached);
        $this->inner->expects($this->never())->method('fetchRates');

        $result = $this->client->fetchRates('10/01/2024');

        $this->assertSame($cached, $result);
    }

    public function testCacheMissCallsInnerClientAndStoresResult(): void
    {
        $rates = ['USD' => ['rate' => 90.4]];

        $this->cache->method('get')->willReturn(null);
        $this->inner->expects($this->once())
            ->method('fetchRates')
            ->with('10/01/2024')
            ->willReturn($rates);
        $this->cache->expects($this->once())->method('set');

        $result = $this->client->fetchRates('10/01/2024');

        $this->assertSame($rates, $result);
    }

    public function testHistoricalDateGetsLongTtl(): void
    {
        $this->cache->method('get')->willReturn(null);
        $this->inner->method('fetchRates')->willReturn([]);

        $this->cache->expects($this->once())
            ->method('set')
            ->with($this->anything(), $this->anything(), 2592000);

        $this->client->fetchRates('10/01/2024');
    }

    public function testTodayGetsShortTtl(): void
    {
        $today = (new DateTime())->format('d/m/Y');

        $this->cache->method('get')->willReturn(null);
        $this->inner->method('fetchRates')->willReturn([]);

        $this->cache->expects($this->once())
            ->method('set')
            ->with($this->anything(), $this->anything(), 3600);

        $this->client->fetchRates($today);
    }
}
