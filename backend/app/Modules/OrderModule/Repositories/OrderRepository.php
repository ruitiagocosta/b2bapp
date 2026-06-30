<?php

namespace App\Modules\OrderModule\Repositories;

use App\Interfaces\RepositoryInterface;
use App\Modules\OrderModule\Models\Order;
use App\Modules\OrderModule\Models\OrderItem;
use App\Modules\OrderModule\Models\OrderStatusHistory;
use App\Modules\OrderModule\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\Shared\Repositories\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Order Repository Implementation
 *
 * Handles order data access with transaction support.
 */
class OrderRepository extends BaseRepository implements OrderRepositoryInterface
{
    /**
     * Create a new repository instance.
     *
     * @param Order $model
     */
    public function __construct(Order $model)
    {
        parent::__construct($model);
        $this->setCachePrefix('order');
    }

    /**
     * Find order by order number.
     *
     * @param string $orderNumber
     * @return Order|null
     */
    public function findByOrderNumber(string $orderNumber): ?Order
    {
        $cacheKey = "order:number:{$orderNumber}";

        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if ($cached instanceof Order) {
            return $cached;
        }

        // Stale or corrupt cache entry (e.g. __PHP_Incomplete_Class from a prior deploy) — evict and re-query.
        \Illuminate\Support\Facades\Cache::forget($cacheKey);

        $order = $this->model->where('order_number', $orderNumber)->first();

        if ($order !== null) {
            \Illuminate\Support\Facades\Cache::put($cacheKey, $order, $this->cacheTTL);
        }

        return $order;
    }

    /**
     * Find order with items and history.
     *
     * @param int $id
     * @return Order|null
     */
    public function findWithDetails(int $id): ?Order
    {
        $cacheKey = "order:{$id}:details";

        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if ($cached instanceof Order) {
            return $cached;
        }

        // Stale or corrupt cache entry (e.g. __PHP_Incomplete_Class from a prior deploy) — evict and re-query.
        \Illuminate\Support\Facades\Cache::forget($cacheKey);

        $order = $this->model->with(['items.product', 'statusHistory.changedByUser', 'customer', 'user'])->find($id);

        if ($order !== null) {
            \Illuminate\Support\Facades\Cache::put($cacheKey, $order, $this->cacheTTL / 2);
        }

        return $order;
    }

    /**
     * Get orders for customer.
     *
     * @param int $customerId
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getCustomerOrders(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->with(['customer', 'user'])->withCount('items')->byCustomer($customerId);

        if (!empty($filters['status'])) {
            $query->byStatus($filters['status']);
        }

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->dateRange($filters['date_from'], $filters['date_to']);
        }

        if (!empty($filters['sort_by'])) {
            $direction = $filters['sort_dir'] ?? 'desc';
            $query->orderBy($filters['sort_by'], $direction);
        } else {
            $query->recent();
        }

        return $query->paginate($perPage);
    }

    /**
     * Get orders by status.
     *
     * @param string $status
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getOrdersByStatus(string $status, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->byStatus($status);

        if (!empty($filters['customer_id'])) {
            $query->byCustomer($filters['customer_id']);
        }

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->dateRange($filters['date_from'], $filters['date_to']);
        }

        return $query->recent()->paginate($perPage);
    }

    /**
     * Get all orders (admin view).
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllOrders(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->with(['customer', 'user'])->withCount('items');

        if (!empty($filters['status'])) {
            $query->byStatus($filters['status']);
        }

        if (!empty($filters['customer_id'])) {
            $query->byCustomer($filters['customer_id']);
        }

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->dateRange($filters['date_from'], $filters['date_to']);
        }

        return $query->recent()->paginate($perPage);
    }

    /**
     * Create order with items.
     *
     * @param array $data
     * @return Order
     */
    public function createWithItems(array $data): Order
    {
        try {
            return DB::transaction(function() use ($data) {
                // Generate order number
                $orderNumber = Order::generateOrderNumber();

                // Create order
                $orderData = [
                    'customer_id' => $data['customer_id'],
                    'user_id' => $data['user_id'],
                    'order_number' => $orderNumber,
                    'status' => 'draft',
                    'total_amount' => 0, // Will be calculated
                    'notes' => $data['notes'] ?? null,
                ];

                $order = $this->model->create($orderData);

                // Create order items
                $totalAmount = 0;
                foreach ($data['items'] as $itemData) {
                    $itemData['order_id'] = $order->id;
                    $itemData['subtotal'] = $itemData['quantity'] * $itemData['unit_price'];

                    $orderItem = OrderItem::create($itemData);
                    $totalAmount += $itemData['subtotal'];
                }

                // Update order total
                $order->total_amount = $totalAmount;
                $order->save();

                // Create initial status history
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => null,
                    'to_status' => 'draft',
                    'changed_by' => $data['user_id'],
                    'reason' => 'Order created',
                ]);

                // Invalidate cache
                $this->invalidateCache($order->id);

                return $order;
            });

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Order creation failed', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);
            throw $e;
        }
    }

    /**
     * Update order status.
     *
     * @param int $id
     * @param string $status
     * @param int $changedBy
     * @param string|null $reason
     * @return Order
     */
    public function updateStatus(int $id, string $status, int $changedBy, ?string $reason = null): Order
    {
        try {
            return DB::transaction(function() use ($id, $status, $changedBy, $reason) {
                $order = $this->model->findOrFail($id);

                // Check if transition is valid
                if (!$order->canTransitionTo($status)) {
                    throw new \InvalidArgumentException(
                        "Cannot transition order from {$order->status} to {$status}"
                    );
                }

                $fromStatus = $order->status;
                $order->status = $status;

                // Update timestamps based on status
                if ($status === 'submitted') {
                    $order->submitted_at = now();
                } elseif ($status === 'approved') {
                    $order->approved_at = now();
                } elseif ($status === 'shipped') {
                    $order->shipped_at = now();
                }

                $order->save();

                // Create status history record
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => $fromStatus,
                    'to_status' => $status,
                    'changed_by' => $changedBy,
                    'reason' => $reason,
                ]);

                // Invalidate cache
                $this->invalidateCache($id);

                return $order->fresh();
            });

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Order status update failed', [
                'order_id' => $id,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get order statistics.
     *
     * @param int|null $customerId
     * @return array
     */
    public function getOrderStatistics(?int $customerId = null): array
    {
        $query = $this->model->query();

        if ($customerId) {
            $query->byCustomer($customerId);
        }

        $totalOrders = $query->count();
        $totalValue = $query->sum('total_amount');

        $statusCounts = $query->select('status', \DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'total_orders' => $totalOrders,
            'total_value' => (float) $totalValue,
            'status_counts' => $statusCounts,
        ];
    }

    /**
     * Invalidate cache for specific order.
     *
     * @param int|null $id
     * @return void
     */
    /**
     * Update order and replace all items within a transaction.
     *
     * @param int $id
     * @param array $data
     * @return Order
     */
    public function updateWithItems(int $id, array $data): Order
    {
        return DB::transaction(function() use ($id, $data) {
            $order = $this->model->findOrFail($id);

            $updateFields = ['notes' => $data['notes'] ?? $order->notes];
            if (isset($data['customer_id'])) {
                $updateFields['customer_id'] = $data['customer_id'];
            }
            $order->update($updateFields);

            $order->items()->delete();

            $totalAmount = 0;
            foreach ($data['items'] as $itemData) {
                $subtotal = $itemData['quantity'] * $itemData['unit_price'];
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $itemData['product_id'],
                    'quantity'   => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'subtotal'   => $subtotal,
                ]);
                $totalAmount += $subtotal;
            }

            $order->total_amount = $totalAmount;
            $order->save();

            $this->invalidateCache($order->id);

            return $order->fresh();
        });
    }

    protected function invalidateCache(?int $id = null): void
    {
        parent::invalidateCache($id);

        if ($id) {
            \Illuminate\Support\Facades\Cache::forget("order:{$id}:details");

            $order = $this->model->find($id);
            if ($order && $order->order_number) {
                // Invalidate order number cache
                \Illuminate\Support\Facades\Cache::forget("order:number:{$order->order_number}");
            }

            // Invalidate customer orders cache
            if ($order && $order->customer_id) {
                \Illuminate\Support\Facades\Cache::forget("orders:customer:{$order->customer_id}*");
            }
        }

        // Invalidate all order listing caches
        \Illuminate\Support\Facades\Cache::forget("orders:list*");
    }
}
