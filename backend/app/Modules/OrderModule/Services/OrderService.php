<?php

namespace App\Modules\OrderModule\Services;

use App\Modules\OrderModule\Models\Order;
use App\Modules\OrderModule\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\OrderModule\Services\OrderValidationService;
use App\Modules\OrderModule\Services\OrderStateService;
use App\Modules\CatalogModule\Services\InventoryService;
use App\Modules\CatalogModule\Services\PricingService;
use App\Modules\CustomerModule\Models\Customer;
use App\Modules\AuthModule\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Exception;

/**
 * Order Service
 *
 * Main service for order management operations.
 */
class OrderService
{
    /**
     * Order repository instance.
     *
     * @var OrderRepositoryInterface
     */
    protected OrderRepositoryInterface $orderRepository;

    /**
     * Validation service instance.
     *
     * @var OrderValidationService
     */
    protected OrderValidationService $validationService;

    /**
     * State service instance.
     *
     * @var OrderStateService
     */
    protected OrderStateService $stateService;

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
     * Create a new order service instance.
     *
     * @param OrderRepositoryInterface $orderRepository
     * @param OrderValidationService $validationService
     * @param OrderStateService $stateService
     * @param InventoryService $inventoryService
     * @param PricingService $pricingService
     */
    public function __construct(
        OrderRepositoryInterface $orderRepository,
        OrderValidationService $validationService,
        OrderStateService $stateService,
        InventoryService $inventoryService,
        PricingService $pricingService
    ) {
        $this->orderRepository = $orderRepository;
        $this->validationService = $validationService;
        $this->stateService = $stateService;
        $this->inventoryService = $inventoryService;
        $this->pricingService = $pricingService;
    }

    /**
     * Get orders for user (customer sees own, admin sees all).
     *
     * @param User $user
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getOrders(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        if ($user->isAdmin()) {
            return $this->orderRepository->getAllOrders($filters, $perPage);
        }

        if ($user->isCustomer()) {
            if (!$user->customer) {
                return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
            }
            return $this->orderRepository->getCustomerOrders($user->customer->id, $filters, $perPage);
        }

        throw new Exception('User has no permission to view orders.');
    }

    /**
     * Get order details.
     *
     * @param int $orderId
     * @param User $user
     * @return array
     * @throws Exception
     */
    public function getOrderDetails(int $orderId, User $user): array
    {
        $order = $this->orderRepository->findWithDetails($orderId);

        if (!$order) {
            throw new Exception('Order not found.');
        }

        // Check permissions
        if ($user->isCustomer() && $order->customer_id !== $user->customer->id) {
            throw new Exception('Access denied. You can only view your own orders.');
        }

        return $order->toArray();
    }

    /**
     * Create new order.
     *
     * @param array $orderData
     * @param User $user
     * @return Order
     * @throws Exception
     */
    public function createOrder(array $orderData, User $user): Order
    {
        if ($user->isAdmin()) {
            $customerId = $orderData['customer_id'] ?? null;
            if (!$customerId) {
                throw new Exception('A customer must be selected when creating an order as admin.');
            }
            $customer = \App\Modules\CustomerModule\Models\Customer::find($customerId);
            if (!$customer) {
                throw new Exception('Selected customer not found.');
            }
        } elseif ($user->isCustomer()) {
            if (!$user->customer) {
                throw new Exception('Your account is not linked to a customer profile. Please contact support.');
            }
            $customer = $user->customer;
        } else {
            throw new Exception('Only customers and admins can create orders.');
        }

        // Validate customer is active
        if (!$customer->active) {
            throw new Exception('Customer account is inactive.');
        }

        // Prepare order data
        $data = [
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'items' => $orderData['items'] ?? [],
            'notes' => $orderData['notes'] ?? null,
        ];

        // Validate order creation
        $validation = $this->validationService->validateOrderCreation($data, $customer);

        if (!$validation['valid']) {
            $errorMessage = implode(', ', array_map(function($error) {
                return $error['message'];
            }, $validation['errors']));

            throw new Exception('Order validation failed: ' . $errorMessage);
        }

        try {
            // Create order
            $order = $this->orderRepository->createWithItems($data);

            // Reserve stock for order items
            foreach ($data['items'] as $item) {
                $this->inventoryService->reserveStock(
                    $item['product_id'],
                    $item['quantity'],
                    $order->id
                );
            }

            return $order->load('items', 'customer', 'user');

        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Order creation failed', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);
            throw $e;
        }
    }

    /**
     * Update order items and notes.
     *
     * @param int $orderId
     * @param array $data
     * @param User $user
     * @return Order
     * @throws Exception
     */
    public function updateOrder(int $orderId, array $data, User $user): Order
    {
        $order = $this->orderRepository->findWithDetails($orderId);

        if (!$order) {
            throw new Exception('Order not found.');
        }

        if ($user->isCustomer()) {
            if ($order->customer_id !== $user->customer->id) {
                throw new Exception('Access denied.');
            }
            if (!$order->isEditable()) {
                throw new Exception('Only draft orders can be edited.');
            }
        } elseif ($user->isAdmin()) {
            if (!in_array($order->status, ['draft', 'submitted'])) {
                throw new Exception('Order cannot be edited in its current status.');
            }
            if (isset($data['customer_id'])) {
                $customer = \App\Modules\CustomerModule\Models\Customer::find($data['customer_id']);
                if (!$customer) {
                    throw new Exception('Selected customer not found.');
                }
            }
        } else {
            throw new Exception('Access denied.');
        }

        foreach ($order->items as $item) {
            $this->inventoryService->releaseStock($item->product_id, $item->quantity, $order->id);
        }

        $updatedOrder = $this->orderRepository->updateWithItems($orderId, $data);

        foreach ($data['items'] as $item) {
            $this->inventoryService->reserveStock($item['product_id'], $item['quantity'], $orderId);
        }

        return $updatedOrder->load('items.product', 'customer', 'user');
    }

    /**
     * Update order status.
     *
     * @param int $orderId
     * @param string $status
     * @param User $user
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function updateOrderStatus(int $orderId, string $status, User $user, ?string $reason = null): array
    {
        if (!$user->isAdmin()) {
            throw new Exception('Only admins can update order status.');
        }

        return $this->stateService->changeStatus($orderId, $status, $user->id, $reason);
    }

    /**
     * Submit order for approval.
     *
     * @param int $orderId
     * @param User $user
     * @return array
     * @throws Exception
     */
    public function submitOrder(int $orderId, User $user): array
    {
        if (!$user->isCustomer()) {
            throw new Exception('Only customers can submit orders.');
        }

        $order = $this->orderRepository->find($orderId);
        if (!$order || $order->customer_id !== $user->customer->id) {
            throw new Exception('Order not found or access denied.');
        }

        return $this->stateService->submitOrder($orderId, $user->id);
    }

    /**
     * Cancel order.
     *
     * @param int $orderId
     * @param User $user
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function cancelOrder(int $orderId, User $user, ?string $reason = null): array
    {
        $order = $this->orderRepository->find($orderId);

        if (!$order) {
            throw new Exception('Order not found.');
        }

        // Customers can only cancel their own orders
        if ($user->isCustomer() && $order->customer_id !== $user->customer->id) {
            throw new Exception('You can only cancel your own orders.');
        }

        return $this->stateService->cancelOrder($orderId, $user->id, $reason);
    }

    /**
     * Get order statistics.
     *
     * @param User|null $user
     * @return array
     */
    public function getOrderStatistics(?User $user = null): array
    {
        $customerId = null;

        if ($user && $user->isCustomer()) {
            $customerId = $user->customer->id;
        }

        return $this->orderRepository->getOrderStatistics($customerId);
    }

    /**
     * Get status workflow information.
     *
     * @return array
     */
    public function getStatusWorkflow(): array
    {
        return $this->stateService->getStatusWorkflow();
    }

    /**
     * Get order by number.
     *
     * @param string $orderNumber
     * @return Order|null
     */
    public function getOrderByNumber(string $orderNumber): ?Order
    {
        return $this->orderRepository->findByOrderNumber($orderNumber);
    }

    /**
     * Get order permissions for user.
     *
     * @param array|Order $order
     * @param User $user
     * @return array
     */
    public function getOrderPermissions(array|Order $order, User $user): array
    {
        $permissions = [
            'can_view' => false,
            'can_edit' => false,
            'can_delete' => false,
            'can_submit' => false,
            'can_cancel' => false,
            'can_update_status' => false,
        ];

        if ($user->isAdmin()) {
            $permissions['can_view'] = true;
            $permissions['can_update_status'] = true;
            $permissions['can_cancel'] = true;
        }

        // Handle both Order objects and arrays from toArray()
        $isOrderObject = $order instanceof Order;
        
        if ($user->isCustomer()) {
            $customerId = $isOrderObject ? $order->customer_id : $order['customer_id'];
            $userId = $user->customer?->id ?? null;

            // Only check permissions for own orders
            if ($customerId === $userId) {
                $permissions['can_view'] = true;
                
                if ($isOrderObject) {
                    $editable = $order->isEditable();
                    $permissions['can_edit'] = $editable;
                    $permissions['can_delete'] = $editable;
                    $permissions['can_submit'] = $order->status === 'draft';
                    $permissions['can_cancel'] = $order->canBeCancelled();
                } else {
                    // For array data, assume edit/delete are available if order exists
                    $permissions['can_edit'] = true;
                    $permissions['can_delete'] = true;
                    $permissions['can_submit'] = isset($order['status']) && $order['status'] === 'draft';
                    $permissions['can_cancel'] = true;
                }
            }
        }

        return $permissions;
    }
}
