<?php

namespace App\Modules\OrderModule\Repositories\Contracts;

use App\Interfaces\RepositoryInterface;
use App\Modules\OrderModule\Models\Order;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Order Repository Interface
 *
 * Defines order-specific data access operations.
 */
interface OrderRepositoryInterface extends RepositoryInterface
{
    /**
     * Find order by order number.
     *
     * @param string $orderNumber
     * @return Order|null
     */
    public function findByOrderNumber(string $orderNumber): ?Order;

    /**
     * Find order with items and history.
     *
     * @param int $id
     * @return Order|null
     */
    public function findWithDetails(int $id): ?Order;

    /**
     * Get orders for customer.
     *
     * @param int $customerId
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getCustomerOrders(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get orders by status.
     *
     * @param string $status
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getOrdersByStatus(string $status, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get all orders (admin view).
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllOrders(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Create order with items.
     *
     * @param array $data
     * @return Order
     */
    public function createWithItems(array $data): Order;

    /**
     * Update order status.
     *
     * @param int $id
     * @param string $status
     * @param int $changedBy
     * @param string|null $reason
     * @return Order
     */
    public function updateStatus(int $id, string $status, int $changedBy, ?string $reason = null): Order;

    /**
     * Get order statistics.
     *
     * @param int|null $customerId
     * @return array
     */
    public function getOrderStatistics(?int $customerId = null): array;
}
