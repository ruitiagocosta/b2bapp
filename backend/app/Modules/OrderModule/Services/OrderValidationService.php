<?php

namespace App\Modules\OrderModule\Services;

use App\Modules\CatalogModule\Services\InventoryService;
use App\Modules\CatalogModule\Services\PricingService;
use App\Modules\CustomerModule\Models\Customer;
use App\Modules\AuthModule\Models\User;
use Exception;

/**
 * Order Validation Service
 *
 * Validates order data and business rules.
 */
class OrderValidationService
{
    /**
     * Inventory service instance.
     *
     * @var InventoryService
     */
    protected InventoryService $inventoryService;

    /**
     * Pricing service instance.
     *
     * @var PricingService
     */
    protected PricingService $pricingService;

    /**
     * Create a new validation service instance.
     *
     * @param InventoryService $inventoryService
     * @param PricingService $pricingService
     */
    public function __construct(InventoryService $inventoryService, PricingService $pricingService)
    {
        $this->inventoryService = $inventoryService;
        $this->pricingService = $pricingService;
    }

    /**
     * Validate order creation request.
     *
     * @param array $orderData
     * @param Customer $customer
     * @return array
     * @throws Exception
     */
    public function validateOrderCreation(array $orderData, Customer $customer): array
    {
        $validationResult = [
            'valid' => true,
            'errors' => [],
            'warnings' => [],
            'order_summary' => null,
        ];

        // Validate customer is active
        if (!$customer->active) {
            $validationResult['valid'] = false;
            $validationResult['errors'][] = [
                'field' => 'customer',
                'message' => 'Customer account is inactive.',
            ];
            return $validationResult;
        }

        // Validate items are present
        if (empty($orderData['items']) || !is_array($orderData['items'])) {
            $validationResult['valid'] = false;
            $validationResult['errors'][] = [
                'field' => 'items',
                'message' => 'Order must contain at least one item.',
            ];
            return $validationResult;
        }

        // Validate each item
        foreach ($orderData['items'] as $index => $item) {
            $itemErrors = $this->validateOrderItem($item, $index);
            if (!empty($itemErrors)) {
                $validationResult['valid'] = false;
                $validationResult['errors'] = array_merge($validationResult['errors'], $itemErrors);
            }
        }

        if (!$validationResult['valid']) {
            return $validationResult;
        }

        // Calculate order total and check credit limit
        try {
            $orderTotal = $this->pricingService->calculateOrderTotal($orderData['items'], $customer);
            $validationResult['order_summary'] = $orderTotal;

            // Check credit limit
            if ($this->pricingService->exceedsCreditLimit($orderTotal['total_amount'], $customer)) {
                $validationResult['valid'] = false;
                $validationResult['errors'][] = [
                    'field' => 'total_amount',
                    'message' => 'Order total exceeds customer credit limit.',
                    'available_credit' => $customer->credit_limit - $orderTotal['total_amount'],
                ];
            }

        } catch (Exception $e) {
            $validationResult['valid'] = false;
            $validationResult['errors'][] = [
                'field' => 'items',
                'message' => 'Error calculating order total: ' . $e->getMessage(),
            ];
        }

        return $validationResult;
    }

    /**
     * Validate individual order item.
     *
     * @param array $item
     * @param int $index
     * @return array
     */
    protected function validateOrderItem(array $item, int $index): array
    {
        $errors = [];

        // Validate required fields
        if (empty($item['product_id'])) {
            $errors[] = [
                'field' => "items.{$index}.product_id",
                'message' => 'Product ID is required.',
            ];
        }

        if (empty($item['quantity']) || !is_numeric($item['quantity']) || $item['quantity'] <= 0) {
            $errors[] = [
                'field' => "items.{$index}.quantity",
                'message' => 'Quantity must be a positive integer.',
            ];
        }

        if (!empty($errors)) {
            return $errors;
        }

        // Validate product exists and is active
        try {
            $stockStatus = $this->inventoryService->getStockStatus($item['product_id']);

            if (!$stockStatus['is_active']) {
                $errors[] = [
                    'field' => "items.{$index}.product_id",
                    'message' => 'Product is not available for ordering.',
                ];
            } elseif (!$stockStatus['is_in_stock']) {
                $errors[] = [
                    'field' => "items.{$index}.quantity",
                    'message' => 'Product is out of stock.',
                    'available_quantity' => $stockStatus['stock_quantity'],
                ];
            } elseif (!$this->inventoryService->hasStock($item['product_id'], $item['quantity'])) {
                $errors[] = [
                    'field' => "items.{$index}.quantity",
                    'message' => sprintf(
                        'Insufficient stock. Available: %d, Requested: %d',
                        $stockStatus['stock_quantity'],
                        $item['quantity']
                    ),
                ];
            }

            // Add low stock warning if applicable
            if ($stockStatus['is_low_stock']) {
                // This is a warning, not an error
                // Will be handled by the calling service
            }

        } catch (Exception $e) {
            $errors[] = [
                'field' => "items.{$index}.product_id",
                'message' => 'Product not found or unavailable.',
            ];
        }

        return $errors;
    }

    /**
     * Validate order status transition.
     *
     * @param int $orderId
     * @param string $newStatus
     * @return array
     * @throws Exception
     */
    public function validateStatusTransition(int $orderId, string $newStatus): array
    {
        $order = \App\Modules\OrderModule\Models\Order::findOrFail($orderId);

        $validationResult = [
            'valid' => true,
            'errors' => [],
            'current_status' => $order->status,
        ];

        if (!$order->canTransitionTo($newStatus)) {
            $validationResult['valid'] = false;
            $validationResult['errors'][] = [
                'field' => 'status',
                'message' => sprintf(
                    'Cannot transition order from "%s" to "%s".',
                    $order->status,
                    $newStatus
                ),
                'valid_transitions' => $order->getValidTransitions()[$order->status] ?? [],
            ];
        }

        return $validationResult;
    }

    /**
     * Validate order can be cancelled.
     *
     * @param int $orderId
     * @return array
     * @throws Exception
     */
    public function validateCancellation(int $orderId): array
    {
        $order = \App\Modules\OrderModule\Models\Order::findOrFail($orderId);

        $validationResult = [
            'valid' => true,
            'errors' => [],
            'can_cancel' => true,
        ];

        if (!$order->canBeCancelled()) {
            $validationResult['valid'] = false;
            $validationResult['can_cancel'] = false;
            $validationResult['errors'][] = [
                'field' => 'status',
                'message' => sprintf(
                    'Order in "%s" status cannot be cancelled.',
                    $order->status
                ),
            ];
        }

        return $validationResult;
    }
}
