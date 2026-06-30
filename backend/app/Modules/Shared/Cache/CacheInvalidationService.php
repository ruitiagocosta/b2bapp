<?php

namespace App\Modules\Shared\Cache;

/**
 * Cache Invalidation Service
 *
 * Handles smart cache invalidation based on entity events.
 */
class CacheInvalidationService
{
    /**
     * Cache service instance.
     *
     * @var CacheService
     */
    protected CacheService $cacheService;

    /**
     * Create a new cache invalidation service instance.
     *
     * @param CacheService $cacheService
     */
    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Invalidate product related caches.
     *
     * @param int $productId
     * @return void
     */
    public function invalidateProduct(int $productId): void
    {
        // Invalidate individual product cache
        $this->cacheService->forget("product:{$productId}");

        // Invalidate product listings
        $this->cacheService->forgetPattern("products:list*");

        // Invalidate product pricing caches
        $this->cacheService->forgetPattern("product:{$productId}:pricing*");

        // Invalidate product details cache
        $this->cacheService->forget("product:{$productId}:details");
    }

    /**
     * Invalidate customer related caches.
     *
     * @param int $customerId
     * @return void
     */
    public function invalidateCustomer(int $customerId): void
    {
        // Invalidate customer cache
        $this->cacheService->forget("customer:{$customerId}");

        // Invalidate customer pricing caches
        $this->cacheService->forgetPattern("pricing:customer:{$customerId}*");

        // Invalidate customer order caches
        $this->cacheService->forgetPattern("orders:customer:{$customerId}*");

        // Invalidate customer lists
        $this->cacheService->forgetPattern("customers:list*");
    }

    /**
     * Invalidate order related caches.
     *
     * @param int $orderId
     * @param int|null $customerId
     * @return void
     */
    public function invalidateOrder(int $orderId, ?int $customerId = null): void
    {
        // Invalidate individual order cache
        $this->cacheService->forget("order:{$orderId}");
        $this->cacheService->forget("order:{$orderId}:details");

        // Invalidate order listings
        $this->cacheService->forgetPattern("orders:list*");

        if ($customerId) {
            // Invalidate customer order caches
            $this->cacheService->forgetPattern("orders:customer:{$customerId}*");
        }
    }

    /**
     * Invalidate price list related caches.
     *
     * @param int $priceListId
     * @return void
     */
    public function invalidatePriceList(int $priceListId): void
    {
        // Invalidate price list cache
        $this->cacheService->forget("price_list:{$priceListId}");

        // Invalidate price list items
        $this->cacheService->forgetPattern("price_list:{$priceListId}:items*");

        // Invalidate all pricing caches (price list changes affect all customers)
        $this->cacheService->forgetPattern("pricing:*");

        // Invalidate all product pricing caches
        $this->cacheService->forgetPattern("product:*:pricing*");
    }

    /**
     * Invalidate stock related caches.
     *
     * @param int $productId
     * @return void
     */
    public function invalidateStock(int $productId): void
    {
        // Invalidate product stock information
        $this->cacheService->forget("product:{$productId}:stock");

        // Invalidate product cache (stock affects availability)
        $this->cacheService->forget("product:{$productId}");

        // Invalidate product listings (availability affects filtering)
        $this->cacheService->forgetPattern("products:list*");
    }

    /**
     * Invalidate all application caches.
     *
     * @return void
     */
    public function invalidateAll(): void
    {
        $this->cacheService->flush();
    }

    /**
     * Warm up cache for frequently accessed data.
     *
     * @param array $entities
     * @return void
     */
    public function warmCache(array $entities = []): void
    {
        // This would be implemented with actual data fetching
        // For now, it's a placeholder for cache warming logic

        foreach ($entities as $entity => $ids) {
            foreach ($ids as $id) {
                // Example: $this->cacheService->remember("{$entity}:{$id}", function() use ($entity, $id) {
                //     return $this->getRepository($entity)->find($id);
                // });
            }
        }
    }

    /**
     * Get cache invalidation patterns for specific entity.
     *
     * @param string $entity
     * @param int $entityId
     * @return array
     */
    public function getInvalidationPatterns(string $entity, int $entityId): array
    {
        return match($entity) {
            'product' => [
                "product:{$entityId}",
                "product:{$entityId}:*",
                "products:list*",
            ],
            'customer' => [
                "customer:{$entityId}",
                "pricing:customer:{$entityId}*",
                "orders:customer:{$entityId}*",
                "customers:list*",
            ],
            'order' => [
                "order:{$entityId}",
                "orders:list*",
            ],
            'price_list' => [
                "price_list:{$entityId}",
                "price_list:{$entityId}:*",
                "pricing:*",
                "product:*:pricing*",
            ],
            default => [],
        };
    }
}