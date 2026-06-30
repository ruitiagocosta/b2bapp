<?php

namespace App\Modules\Shared\Cache;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

/**
 * Cache Service Implementation
 *
 * Provides unified caching operations with Redis support.
 */
class CacheService implements CacheServiceInterface
{
    /**
     * Cache key prefix for the application.
     *
     * @var string
     */
    protected string $prefix = 'b2bapp';

    /**
     * Default TTL in seconds.
     *
     * @var int
     */
    protected int $defaultTTL = 3600;

    /**
     * Create a new cache service instance.
     */
    public function __construct()
    {
        $this->prefix = config('cache.prefix', 'b2bapp');
    }

    /**
     * Remember value in cache.
     *
     * @param string $key
     * @param callable $callback
     * @param int $ttl
     * @return mixed
     */
    public function remember(string $key, callable $callback, int $ttl = 3600)
    {
        return Cache::remember($this->getPrefixedKey($key), $ttl, $callback);
    }

    /**
     * Remember value forever in cache.
     *
     * @param string $key
     * @param callable $callback
     * @return mixed
     */
    public function rememberForever(string $key, callable $callback)
    {
        return Cache::rememberForever($this->getPrefixedKey($key), $callback);
    }

    /**
     * Put value in cache.
     *
     * @param string $key
     * @param mixed $value
     * @param int $ttl
     * @return bool
     */
    public function put(string $key, $value, int $ttl = 3600): bool
    {
        return Cache::put($this->getPrefixedKey($key), $value, $ttl);
    }

    /**
     * Get value from cache.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return Cache::get($this->getPrefixedKey($key), $default);
    }

    /**
     * Check if key exists in cache.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return Cache::has($this->getPrefixedKey($key));
    }

    /**
     * Forget value from cache.
     *
     * @param string $key
     * @return bool
     */
    public function forget(string $key): bool
    {
        return Cache::forget($this->getPrefixedKey($key));
    }

    /**
     * Forget values by pattern.
     *
     * @param string $pattern
     * @return int
     */
    public function forgetPattern(string $pattern): int
    {
        if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
            $redis = Redis::connection();
            $searchPattern = $this->getPrefixedKey($pattern);
            $keys = $redis->keys("*{$searchPattern}*");

            if (!empty($keys)) {
                return $redis->del($keys);
            }
        }

        return 0;
    }

    /**
     * Flush all cache.
     *
     * @return bool
     */
    public function flush(): bool
    {
        return Cache::flush();
    }

    /**
     * Generate cache key from parameters.
     *
     * @param string $prefix
     * @param array $parameters
     * @return string
     */
    public function generateKey(string $prefix, array $parameters = []): string
    {
        $key = $prefix;

        if (!empty($parameters)) {
            ksort($parameters); // Ensure consistent key generation
            $key .= ':' . md5(json_encode($parameters));
        }

        return $key;
    }

    /**
     * Get prefixed cache key.
     *
     * @param string $key
     * @return string
     */
    protected function getPrefixedKey(string $key): string
    {
        return "{$this->prefix}:{$key}";
    }

    /**
     * Get cache statistics.
     *
     * @return array
     */
    public function getStats(): array
    {
        if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
            $redis = Redis::connection();
            $info = $redis->info();

            return [
                'used_memory' => $info['used_memory_human'] ?? 'N/A',
                'connected_clients' => $info['connected_clients'] ?? 'N/A',
                'total_commands' => $info['total_commands_processed'] ?? 'N/A',
                'keyspace' => $this->getKeyspaceInfo(),
            ];
        }

        return [];
    }

    /**
     * Get keyspace information.
     *
     * @return array
     */
    protected function getKeyspaceInfo(): array
    {
        if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
            $redis = Redis::connection();
            $keys = $redis->keys("{$this->prefix}:*");

            $keyCount = count($keys);

            if ($keyCount > 0) {
                // Group keys by pattern
                $groups = [];
                foreach ($keys as $key) {
                    $parts = explode(':', $key);
                    if (count($parts) >= 2) {
                        $group = $parts[1]; // Second part is usually the entity type
                        $groups[$group] = ($groups[$group] ?? 0) + 1;
                    }
                }

                return [
                    'total_keys' => $keyCount,
                    'groups' => $groups,
                ];
            }
        }

        return ['total_keys' => 0];
    }
}