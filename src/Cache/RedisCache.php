<?php

declare(strict_types=1);

namespace App\Cache;

use Predis\Client;

class RedisCache
{
    private Client $redis;

    public function __construct()
    {
        $this->redis = new Client([
            'scheme' => 'tcp',
            'host' => $_ENV['REDIS_HOST'] ?? '127.0.0.1',
            'port' => (int)($_ENV['REDIS_PORT'] ?? 6379),
        ]);
    }

    public function get(string $key): mixed
    {
        $value = $this->redis->get($key);
        return $value !== null ? json_decode($value, true) : null;
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        $this->redis->setex($key, $ttl, json_encode($value, JSON_UNESCAPED_UNICODE));
    }
}
