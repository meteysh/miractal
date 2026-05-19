<?php

declare(strict_types=1);

namespace App\Currency;

use App\Cache\RedisCache;
use DateTime;

class CachedCbrClient implements RatesClientInterface
{
    /**
     * 30 дней, данные никогда не меняются
     */
    private const int TTL_HISTORICAL = 2592000;
    /**
     * 1 час - CBR обновляет данные раз в день
     */
    private const int TTL_TODAY = 3600;

    public function __construct(
        private readonly RatesClientInterface $inner,
        private readonly RedisCache $cache
    ) {}

    public function fetchRates(string $date): array
    {
        $key = "cbr:rates:$date";
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return $cached;
        }

        $rates = $this->inner->fetchRates($date);

        $ttl = $this->isToday($date) ? self::TTL_TODAY : self::TTL_HISTORICAL;
        $this->cache->set($key, $rates, $ttl);

        return $rates;
    }

    /**
     * $date в формате CBR: DD/MM/YYYY
     */
    private function isToday(string $date): bool
    {
        $dt = DateTime::createFromFormat('d/m/Y', $date);
        return $dt && $dt->format('Y-m-d') === (new DateTime())->format('Y-m-d');
    }
}
