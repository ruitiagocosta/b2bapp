<?php

namespace App\Modules\CatalogModule\Repositories\Contracts;

use App\Interfaces\RepositoryInterface;
use App\Modules\CatalogModule\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Product Repository Interface
 *
 * Defines product-specific data access operations.
 */
interface ProductRepositoryInterface extends RepositoryInterface
{
    /**
     * Find product by SKU.
     *
     * @param string $sku
     * @return Product|null
     */
    public function findBySku(string $sku): ?Product;

    /**
     * Find product with pricing for specific customer.
     *
     * @param int $id
     * @param int|null $priceListId
     * @return array|null
     */
    public function findWithPricing(int $id, ?int $priceListId = null): ?array;

    /**
     * Get active products with filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getActiveWithFilters(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get available products (in stock).
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAvailable(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Search products by term.
     *
     * @param string $search
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function search(string $search, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get products by category.
     *
     * @param string $category
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getByCategory(string $category, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Update product stock.
     *
     * @param int $productId
     * @param int $quantity
     * @param string $type
     * @param string|null $referenceType
     * @param int|null $referenceId
     * @param string|null $notes
     * @return bool
     */
    public function updateStock(
        int $productId,
        int $quantity,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null
    ): bool;

    /**
     * Get low stock products.
     *
     * @return Collection
     */
    public function getLowStockProducts(): Collection;

    /**
     * Get out of stock products.
     *
     * @return Collection
     */
    public function getOutOfStockProducts(): Collection;
}