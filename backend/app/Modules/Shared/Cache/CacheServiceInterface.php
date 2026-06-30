<?php

namespace App\Modules\Shared\Cache;

/**
 * Cache Service Interface
 *
 * Defines unified caching operations across the application.
 */
interface CacheServiceInterface
{
    /**
     * Remember value in cache.
     *
     * @param string $key
     * @param callable $callback
     * @param int $ttl Time to live in seconds
     * @return mixed
     */
    public function remember(string $key, callable $callback, int $ttl = 3600);

    /**
     * Remember value forever in cache.
     *
     * @param string $key
     * @param callable $callback
     * @return mixed
     */
    public function rememberForever(string $key, callable $callback);

    /**
     * Put value in cache.
     *
     * @param string $key
     * @param mixed $value
     * @param int $ttl
     * @return bool
     */
    public function put(string $key, $value, int $ttl = 3600): bool;

    /**
     * Get value from cache.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null);

    /**
     * Check if key exists in cache.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool;

    /**
     * Forget value from cache.
     *
     * @param string $key
     * @return bool
     */
    public function forget(string $key): bool;

    /**
     * Forget values by pattern.
     *
     * @param string $pattern
     * @return int Number of keys deleted
     */
    public function forgetPattern(string $pattern): int;

    /**
     * Flush all cache.
     *
     * @return bool
     */
    public function flush(): bool;

    /**
     * Generate cache key from parameters.
     *
     * @param string $prefix
     * @param array $parameters
     * @return string
     */
    public function generateKey(string $prefix, array $parameters = []): string;
}