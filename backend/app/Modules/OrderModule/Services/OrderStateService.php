<?php

namespace App\Modules\OrderModule\Services;

use App\Modules\OrderModule\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\OrderModule\Services\OrderValidationService;
use App\Modules\Shared\Cache\CacheInvalidationService;
use App\Modules\Shared\Events\EventPublisher;
use Exception;

/**
 * Order State Service
 *
 * Manages order status transitions and workflow.
 */
class OrderStateService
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
     * Cache invalidation service.
     *
     * @var CacheInvalidationService
     */
    protected CacheInvalidationService $cacheInvalidationService;

    /**
     * Event publisher service.
     *
     * @var EventPublisher
     */
    protected EventPublisher $eventPublisher;

    /**
     * Create a new state service instance.
     *
     * @param OrderRepositoryInterface $orderRepository
     * @param OrderValidationService $validationService
     * @param CacheInvalidationService $cacheInvalidationService
     * @param EventPublisher $eventPublisher
     */
    public function __construct(
        OrderRepositoryInterface $orderRepository,
        OrderValidationService $validationService,
        CacheInvalidationService $cacheInvalidationService,
        EventPublisher $eventPublisher
    ) {
        $this->orderRepository = $orderRepository;
        $this->validationService = $validationService;
        $this->cacheInvalidationService = $cacheInvalidationService;
        $this->eventPublisher = $eventPublisher;
    }

    /**
     * Change order status.
     *
     * @param int $orderId
     * @param string $newStatus
     * @param int $changedBy
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function changeStatus(int $orderId, string $newStatus, int $changedBy, ?string $reason = null): array
    {
        // Validate status transition
        $validation = $this->validationService->validateStatusTransition($orderId, $newStatus);

        if (!$validation['valid']) {
            throw new Exception($validation['errors'][0]['message']);
        }

        try {
            // Update status
            $order = $this->orderRepository->updateStatus($orderId, $newStatus, $changedBy, $reason);

            // Publish Socket.io event
            $this->publishStatusChangeEvent($order, $validation['current_status'], $newStatus);

            // Invalidate related caches
            $this->cacheInvalidationService->invalidateOrder($order->id, $order->customer_id);

            return [
                'success' => true,
                'order' => $order->load('items', 'statusHistory')->toArray(),
                'message' => sprintf('Order status changed from "%s" to "%s"', $validation['current_status'], $newStatus),
            ];

        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Order status change failed', [
                'order_id' => $orderId,
                'new_status' => $newStatus,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Submit order for approval.
     *
     * @param int $orderId
     * @param int $userId
     * @return array
     * @throws Exception
     */
    public function submitOrder(int $orderId, int $userId): array
    {
        return $this->changeStatus($orderId, 'submitted', $userId, 'Order submitted for approval');
    }

    /**
     * Approve order.
     *
     * @param int $orderId
     * @param int $adminId
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function approveOrder(int $orderId, int $adminId, ?string $reason = null): array
    {
        return $this->changeStatus($orderId, 'approved', $adminId, $reason ?? 'Order approved');
    }

    /**
     * Reject order.
     *
     * @param int $orderId
     * @param int $adminId
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function rejectOrder(int $orderId, int $adminId, ?string $reason = null): array
    {
        return $this->changeStatus($orderId, 'rejected', $adminId, $reason ?? 'Order rejected');
    }

    /**
     * Process order (move to processing).
     *
     * @param int $orderId
     * @param int $adminId
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function processOrder(int $orderId, int $adminId, ?string $reason = null): array
    {
        return $this->changeStatus($orderId, 'processing', $adminId, $reason ?? 'Order moved to processing');
    }

    /**
     * Ship order.
     *
     * @param int $orderId
     * @param int $adminId
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function shipOrder(int $orderId, int $adminId, ?string $reason = null): array
    {
        return $this->changeStatus($orderId, 'shipped', $adminId, $reason ?? 'Order shipped');
    }

    /**
     * Cancel order.
     *
     * @param int $orderId
     * @param int $userId
     * @param string|null $reason
     * @return array
     * @throws Exception
     */
    public function cancelOrder(int $orderId, int $userId, ?string $reason = null): array
    {
        // Validate can be cancelled
        $validation = $this->validationService->validateCancellation($orderId);

        if (!$validation['valid']) {
            throw new Exception($validation['errors'][0]['message']);
        }

        return $this->changeStatus($orderId, 'cancelled', $userId, $reason ?? 'Order cancelled by customer');
    }

    /**
     * Get order status workflow.
     *
     * @return array
     */
    public function getStatusWorkflow(): array
    {
        return [
            'draft' => [
                'next' => ['submitted', 'cancelled'],
                'description' => 'Initial order state',
                'editable' => true,
                'customer_actions' => ['edit', 'delete', 'submit'],
                'admin_actions' => [],
            ],
            'submitted' => [
                'next' => ['approved', 'rejected', 'cancelled'],
                'description' => 'Awaiting approval',
                'editable' => false,
                'customer_actions' => ['cancel'],
                'admin_actions' => ['approve', 'reject', 'cancel'],
            ],
            'approved' => [
                'next' => ['processing', 'cancelled'],
                'description' => 'Approved, awaiting processing',
                'editable' => false,
                'customer_actions' => [],
                'admin_actions' => ['process', 'cancel'],
            ],
            'processing' => [
                'next' => ['shipped', 'cancelled'],
                'description' => 'Order being prepared',
                'editable' => false,
                'customer_actions' => [],
                'admin_actions' => ['ship', 'cancel'],
            ],
            'shipped' => [
                'next' => [],
                'description' => 'Order has been shipped',
                'editable' => false,
                'customer_actions' => [],
                'admin_actions' => [],
                'final' => true,
            ],
            'cancelled' => [
                'next' => [],
                'description' => 'Order has been cancelled',
                'editable' => false,
                'customer_actions' => [],
                'admin_actions' => [],
                'final' => true,
            ],
            'rejected' => [
                'next' => [],
                'description' => 'Order has been rejected',
                'editable' => false,
                'customer_actions' => [],
                'admin_actions' => [],
                'final' => true,
            ],
        ];
    }

    /**
     * Publish Socket.io event for status change.
     *
     * @param \App\Modules\OrderModule\Models\Order $order
     * @param string $fromStatus
     * @param string $toStatus
     * @return void
     */
    protected function publishStatusChangeEvent($order, string $fromStatus, string $toStatus): void
    {
        try {
            $this->eventPublisher->publishToCustomer(
                $order->customer_id,
                'order:status_changed',
                [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'timestamp' => now()->toIso8601String(),
                    'customer_name' => $order->customer->company_name ?? null,
                ]
            );

            // Also publish to admins for visibility
            $this->eventPublisher->publishToAdmins(
                'order:status_changed',
                [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'customer_id' => $order->customer_id,
                    'timestamp' => now()->toIso8601String(),
                ]
            );

        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to publish status change event', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
