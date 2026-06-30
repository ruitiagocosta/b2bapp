<?php

namespace App\Modules\CatalogModule\Services;

use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\CatalogModule\Models\StockMovement;
use Exception;

/**
 * Inventory Service
 *
 * Handles stock management and inventory operations.
 */
class InventoryService
{
    /**
     * Product repository instance.
     *
     * @var ProductRepositoryInterface
     */
    protected ProductRepositoryInterface $productRepository;

    /**
     * Create a new inventory service instance.
     *
     * @param ProductRepositoryInterface $productRepository
     */
    public function __construct(ProductRepositoryInterface $productRepository)
    {
        $this->productRepository = $productRepository;
    }

    /**
     * Add stock to product.
     *
     * @param int $productId
     * @param int $quantity
     * @param string|null $referenceType
     * @param int|null $referenceId
     * @param string|null $notes
     * @return bool
     */
    public function addStock(
        int $productId,
        int $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null
    ): bool {
        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive for stock addition.');
        }

        return $this->productRepository->updateStock(
            $productId,
            $quantity,
            'in',
            $referenceType,
            $referenceId,
            $notes
        );
    }

    /**
     * Remove stock from product.
     *
     * @param int $productId
     * @param int $quantity
     * @param string|null $referenceType
     * @param int|null $referenceId
     * @param string|null $notes
     * @return bool
     * @throws Exception
     */
    public function removeStock(
        int $productId,
        int $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null
    ): bool {
        if ($quantity <= 0) {
            throw new Exception('Quantity must be positive for stock removal.');
        }

        $product = $this->productRepository->find($productId);

        if (!$product) {
            throw new Exception('Product not found.');
        }

        if (!$product->isInStock($quantity)) {
            throw new Exception(
                "Insufficient stock. Available: {$product->stock_quantity}, Requested: {$quantity}"
            );
        }

        return $this->productRepository->updateStock(
            $productId,
            $quantity,
            'out',
            $referenceType,
            $referenceId,
            $notes
        );
    }

    /**
     * Adjust stock to specific quantity.
     *
     * @param int $productId
     * @param int $newQuantity
     * @param string|null $notes
     * @return bool
     */
    public function adjustStock(int $productId, int $newQuantity, ?string $notes = null): bool
    {
        if ($newQuantity < 0) {
            throw new Exception('Stock quantity cannot be negative.');
        }

        $product = $this->productRepository->find($productId);

        if (!$product) {
            throw new Exception('Product not found.');
        }

        $adjustment = $newQuantity - $product->stock_quantity;

        return $this->productRepository->updateStock(
            $productId,
            abs($adjustment),
            'adjustment',
            'manual',
            null,
            $notes ?? "Stock adjustment from {$product->stock_quantity} to {$newQuantity}"
        );
    }

    /**
     * Check if sufficient stock available.
     *
     * @param int $productId
     * @param int $quantity
     * @return bool
     */
    public function hasStock(int $productId, int $quantity): bool
    {
        $product = $this->productRepository->find($productId);

        if (!$product) {
            return false;
        }

        return $product->isInStock($quantity);
    }

    /**
     * Get stock status for product.
     *
     * @param int $productId
     * @return array
     */
    public function getStockStatus(int $productId): array
    {
        $product = $this->productRepository->find($productId);

        if (!$product) {
            throw new Exception('Product not found.');
        }

        return [
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'stock_quantity' => $product->stock_quantity,
            'min_stock_level' => $product->min_stock_level,
            'availability_status' => $product->getAvailabilityStatus(),
            'is_low_stock' => $product->isLowStock(),
            'is_in_stock' => $product->isInStock(),
            'is_active' => $product->active,
        ];
    }

    /**
     * Get inventory summary.
     *
     * @return array
     */
    public function getInventorySummary(): array
    {
        $lowStockProducts = $this->productRepository->getLowStockProducts();
        $outOfStockProducts = $this->productRepository->getOutOfStockProducts();

        return [
            'low_stock_count' => $lowStockProducts->count(),
            'out_of_stock_count' => $outOfStockProducts->count(),
            'low_stock_products' => $lowStockProducts->map(function ($product) {
                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'stock_quantity' => $product->stock_quantity,
                    'min_stock_level' => $product->min_stock_level,
                ];
            })->toArray(),
            'out_of_stock_products' => $outOfStockProducts->map(function ($product) {
                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                ];
            })->toArray(),
        ];
    }

    /**
     * Get stock movements for product.
     *
     * @param int $productId
     * @param int $limit
     * @return array
     */
    public function getStockMovements(int $productId, int $limit = 50): array
    {
        $movements = StockMovement::where('product_id', $productId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($movement) {
                return [
                    'id' => $movement->id,
                    'type' => $movement->type,
                    'quantity' => $movement->quantity,
                    'reference_type' => $movement->reference_type,
                    'reference_id' => $movement->reference_id,
                    'notes' => $movement->notes,
                    'created_at' => $movement->created_at->toIso8601String(),
                ];
            })->toArray();

        return $movements;
    }

    /**
     * Reserve stock for order (prevents overselling).
     *
     * @param int $productId
     * @param int $quantity
     * @param int $orderId
     * @return bool
     * @throws Exception
     */
    public function reserveStock(int $productId, int $quantity, int $orderId): bool
    {
        if (!$this->hasStock($productId, $quantity)) {
            throw new Exception('Insufficient stock for reservation.');
        }

        return $this->productRepository->updateStock(
            $productId,
            $quantity,
            'out',
            'order',
            $orderId,
            "Stock reserved for order #{$orderId}"
        );
    }

    /**
     * Release reserved stock (order cancelled).
     *
     * @param int $productId
     * @param int $quantity
     * @param int $orderId
     * @return bool
     */
    public function releaseStock(int $productId, int $quantity, int $orderId): bool
    {
        return $this->productRepository->updateStock(
            $productId,
            $quantity,
            'in',
            'order',
            $orderId,
            "Stock released from cancelled order #{$orderId}"
        );
    }

    /**
     * Confirm stock deduction (order completed).
     *
     * @param int $productId
     * @param int $quantity
     * @param int $orderId
     * @return bool
     */
    public function confirmStockDeduction(int $productId, int $quantity, int $orderId): bool
    {
        // Stock already reserved, just add confirmation record
        return StockMovement::create([
            'product_id' => $productId,
            'type' => 'adjustment',
            'quantity' => $quantity,
            'reference_type' => 'order',
            'reference_id' => $orderId,
            'notes' => "Stock confirmed for completed order #{$orderId}",
        ]) !== null;
    }
}