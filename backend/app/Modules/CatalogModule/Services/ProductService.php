<?php

namespace App\Modules\CatalogModule\Services;

use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\CatalogModule\Repositories\ProductRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Product Service
 *
 * Main service for product management operations.
 */
class ProductService
{
    /**
     * Product repository instance.
     *
     * @var ProductRepositoryInterface
     */
    protected ProductRepositoryInterface $productRepository;

    /**
     * Pricing service instance.
     *
     * @var PricingService
     */
    protected PricingService $pricingService;

    /**
     * Inventory service instance.
     *
     * @var InventoryService
     */
    protected InventoryService $inventoryService;

    /**
     * Create a new product service instance.
     *
     * @param ProductRepositoryInterface $productRepository
     * @param PricingService $pricingService
     * @param InventoryService $inventoryService
     */
    public function __construct(
        ProductRepositoryInterface $productRepository,
        PricingService $pricingService,
        InventoryService $inventoryService
    ) {
        $this->productRepository = $productRepository;
        $this->pricingService = $pricingService;
        $this->inventoryService = $inventoryService;
    }

    /**
     * Get all products with optional customer pricing.
     *
     * @param array $filters
     * @param int|null $priceListId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getProducts(array $filters = [], ?int $priceListId = null, int $perPage = 15): LengthAwarePaginator
    {
        $products = $this->productRepository->getActiveWithFilters($filters, $perPage);

        // Add customer pricing if price list ID provided
        if ($priceListId) {
            $products->getCollection()->transform(function ($product) use ($priceListId) {
                $productData = $product->toArray();
                $pricing = $this->pricingService->getProductPrice($product, $priceListId);
                $productData['customer_price'] = $pricing['customer_price'];
                $productData['price_tier'] = $pricing['price_list_name'];
                $productData['available'] = $product->isInStock();
                return $productData;
            });
        }

        return $products;
    }

    /**
     * Search products.
     *
     * @param string $search
     * @param array $filters
     * @param int|null $priceListId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function searchProducts(
        string $search,
        array $filters = [],
        ?int $priceListId = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $products = $this->productRepository->search($search, $filters, $perPage);

        if ($priceListId) {
            $products->getCollection()->transform(function ($product) use ($priceListId) {
                $productData = $product->toArray();
                $pricing = $this->pricingService->getProductPrice($product, $priceListId);
                $productData['customer_price'] = $pricing['customer_price'];
                $productData['available'] = $product->isInStock();
                return $productData;
            });
        }

        return $products;
    }

    /**
     * Get product details with pricing.
     *
     * @param int $id
     * @param int|null $priceListId
     * @return array|null
     */
    public function getProductDetails(int $id, ?int $priceListId = null): ?array
    {
        return $this->productRepository->findWithPricing($id, $priceListId);
    }

    /**
     * Create new product.
     *
     * @param array $data
     * @return Product
     */
    public function createProduct(array $data): Product
    {
        $product = $this->productRepository->create($data);

        // Invalidate product cache
        Cache::forget('products:list*');

        return $product;
    }

    /**
     * Update existing product.
     *
     * @param int $id
     * @param array $data
     * @return Product
     */
    public function updateProduct(int $id, array $data): Product
    {
        $product = $this->productRepository->update($id, $data);

        // Invalidate related caches
        Cache::forget('products:list*');
        Cache::forget("product:{$id}*");

        return $product;
    }

    /**
     * Delete product.
     *
     * @param int $id
     * @return bool
     */
    public function deleteProduct(int $id): bool
    {
        $result = $this->productRepository->delete($id);

        // Invalidate caches
        Cache::forget('products:list*');
        Cache::forget("product:{$id}*");

        return $result;
    }

    /**
     * Get products by category.
     *
     * @param string $category
     * @param int|null $priceListId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getProductsByCategory(string $category, ?int $priceListId = null, int $perPage = 15): LengthAwarePaginator
    {
        $products = $this->productRepository->getByCategory($category, [], $perPage);

        if ($priceListId) {
            $products->getCollection()->transform(function ($product) use ($priceListId) {
                $productData = $product->toArray();
                $pricing = $this->pricingService->getProductPrice($product, $priceListId);
                $productData['customer_price'] = $pricing['customer_price'];
                $productData['available'] = $product->isInStock();
                return $productData;
            });
        }

        return $products;
    }

    /**
     * Get low stock products.
     *
     * @return Collection
     */
    public function getLowStockProducts(): Collection
    {
        return $this->productRepository->getLowStockProducts();
    }

    /**
     * Get inventory summary.
     *
     * @return array
     */
    public function getInventorySummary(): array
    {
        return $this->inventoryService->getInventorySummary();
    }

    /**
     * Validate product availability for order.
     *
     * @param array $items [['product_id' => int, 'quantity' => int], ...]
     * @return array
     */
    public function validateProductAvailability(array $items): array
    {
        $validationResult = [
            'valid' => true,
            'unavailable_items' => [],
            'warnings' => [],
        ];

        foreach ($items as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];

            try {
                $stockStatus = $this->inventoryService->getStockStatus($productId);

                if (!$stockStatus['is_in_stock']) {
                    $validationResult['valid'] = false;
                    $validationResult['unavailable_items'][] = [
                        'product_id' => $productId,
                        'requested_quantity' => $quantity,
                        'available_quantity' => $stockStatus['stock_quantity'],
                        'message' => "Product is out of stock",
                    ];
                } elseif (!$this->inventoryService->hasStock($productId, $quantity)) {
                    $validationResult['valid'] = false;
                    $validationResult['unavailable_items'][] = [
                        'product_id' => $productId,
                        'requested_quantity' => $quantity,
                        'available_quantity' => $stockStatus['stock_quantity'],
                        'message' => "Insufficient stock. Available: {$stockStatus['stock_quantity']}, Requested: {$quantity}",
                    ];
                }

                if ($stockStatus['is_low_stock']) {
                    $validationResult['warnings'][] = [
                        'product_id' => $productId,
                        'message' => "Product is low on stock ({$stockStatus['stock_quantity']} units remaining)",
                    ];
                }

            } catch (\Exception $e) {
                $validationResult['valid'] = false;
                $validationResult['unavailable_items'][] = [
                    'product_id' => $productId,
                    'requested_quantity' => $quantity,
                    'message' => "Product not found or unavailable",
                ];
            }
        }

        return $validationResult;
    }

    /**
     * Reserve stock for order.
     *
     * @param array $items
     * @param int $orderId
     * @return bool
     * @throws \Exception
     */
    public function reserveStockForOrder(array $items, int $orderId): bool
    {
        foreach ($items as $item) {
            $this->inventoryService->reserveStock(
                $item['product_id'],
                $item['quantity'],
                $orderId
            );
        }

        return true;
    }

    /**
     * Get available product categories.
     *
     * @return array
     */
    public function getCategories(): array
    {
        return [
            'papel_a4' => 'Papel A4',
            'bobines' => 'Bobines',
            'envelopes' => 'Envelopes',
            'outros' => 'Outros',
        ];
    }
}