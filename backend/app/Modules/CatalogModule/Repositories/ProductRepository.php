<?php

namespace App\Modules\CatalogModule\Repositories;

use App\Interfaces\RepositoryInterface;
use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\CatalogModule\Models\StockMovement;
use App\Modules\Shared\Repositories\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Product Repository Implementation
 *
 * Handles product data access with caching support.
 */
class ProductRepository extends BaseRepository implements ProductRepositoryInterface
{
    /**
     * Create a new repository instance.
     *
     * @param Product $model
     */
    public function __construct(Product $model)
    {
        parent::__construct($model);
        $this->setCachePrefix('product');
    }

    /**
     * Find product by SKU.
     *
     * @param string $sku
     * @return Product|null
     */
    public function findBySku(string $sku): ?Product
    {
        $cacheKey = "product:sku:{$sku}";

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, $this->cacheTTL, function() use ($sku) {
            return $this->model->where('sku', $sku)->first();
        });
    }

    /**
     * Find product with pricing for specific customer.
     *
     * @param int $id
     * @param int|null $priceListId
     * @return array|null
     */
    public function findWithPricing(int $id, ?int $priceListId = null): ?array
    {
        $priceKey = $priceListId ? "product:{$id}:pricing:{$priceListId}" : "product:{$id}:pricing:none";

        return \Illuminate\Support\Facades\Cache::remember($priceKey, $this->cacheTTL, function() use ($id, $priceListId) {
            $product = $this->model->find($id);
            if (!$product) {
                return null;
            }

            $productData = $product->toArray();
            $productData['customer_price'] = $product->getEffectivePrice($priceListId);
            $productData['price_tier'] = $priceListId ? $this->getPriceListName($priceListId) : 'base';
            $productData['available'] = $product->isInStock();
            $productData['availability_status'] = $product->getAvailabilityStatus();

            return $productData;
        });
    }

    /**
     * Get active products with filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getActiveWithFilters(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->applyFilters($this->model->active(), $filters)->paginate($perPage);
    }

    /**
     * Get available products (in stock).
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAvailable(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->applyFilters($this->model->active()->available(), $filters)->paginate($perPage);
    }

    /**
     * Search products by term.
     *
     * @param string $search
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function search(string $search, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->active()->search($search);
        return $this->applyFilters($query, $filters)->paginate($perPage);
    }

    /**
     * Get products by category.
     *
     * @param string $category
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getByCategory(string $category, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->active()->byCategory($category);
        return $this->applyFilters($query, $filters)->paginate($perPage);
    }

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
    ): bool {
        try {
            DB::transaction(function() use ($productId, $quantity, $type, $referenceType, $referenceId, $notes) {
                $product = $this->model->findOrFail($productId);

                // Update stock quantity based on movement type
                $newQuantity = match($type) {
                    'in' => $product->stock_quantity + $quantity,
                    'out' => $product->stock_quantity - $quantity,
                    'adjustment' => $quantity,
                    default => $product->stock_quantity,
                };

                // Update product stock
                $product->update(['stock_quantity' => $newQuantity]);

                // Create stock movement record
                StockMovement::create([
                    'product_id' => $productId,
                    'type' => $type,
                    'quantity' => $quantity,
                    'reference_type' => $referenceType ?? 'manual',
                    'reference_id' => $referenceId,
                    'notes' => $notes,
                ]);
            });

            // Invalidate cache
            $this->invalidateCache($productId);

            return true;

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Stock update failed', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Get low stock products.
     *
     * @return Collection
     */
    public function getLowStockProducts(): Collection
    {
        return $this->model->active()
            ->whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->where('stock_quantity', '>', 0)
            ->get();
    }

    /**
     * Get out of stock products.
     *
     * @return Collection
     */
    public function getOutOfStockProducts(): Collection
    {
        return $this->model->active()
            ->where('stock_quantity', '<=', 0)
            ->get();
    }

    /**
     * Apply filters to query.
     *
     * @param mixed $query
     * @param array $filters
     * @return mixed
     */
    protected function applyFilters($query, array $filters = [])
    {
        if (!empty($filters['category'])) {
            $query->byCategory($filters['category']);
        }

        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (isset($filters['available']) && $filters['available']) {
            $query->available();
        }

        if (!empty($filters['sort_by'])) {
            $direction = $filters['sort_dir'] ?? 'asc';
            $query->orderBy($filters['sort_by'], $direction);
        }

        return $query;
    }

    /**
     * Get price list name by ID.
     *
     * @param int $priceListId
     * @return string
     */
    protected function getPriceListName(int $priceListId): string
    {
        $priceLists = [
            1 => 'STANDARD',
            2 => 'GOLD',
            3 => 'PLATINUM',
        ];

        return $priceLists[$priceListId] ?? 'UNKNOWN';
    }

    /**
     * Invalidate cache for specific product.
     *
     * @param int|null $id
     * @return void
     */
    protected function invalidateCache(?int $id = null): void
    {
        parent::invalidateCache($id);

        if ($id) {
            $product = $this->model->find($id);
            if ($product && $product->sku) {
                // Invalidate SKU-based cache
                \Illuminate\Support\Facades\Cache::forget("product:sku:{$product->sku}");
            }
        }

        // Invalidate all product listing caches
        \Illuminate\Support\Facades\Cache::forget("products:list*");
    }
}