<?php

namespace App\Modules\OrderModule\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrderModule\Requests\UpdateOrderStatusRequest;
use App\Modules\OrderModule\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Order Status Controller
 *
 * Handles admin-only order status updates.
 */
class OrderStatusController extends Controller
{
    /**
     * Order service instance.
     *
     * @var OrderService
     */
    protected OrderService $orderService;

    /**
     * Create a new controller instance.
     *
     * @param OrderService $orderService
     */
    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Update order status (Admin only).
     *
     * @param UpdateOrderStatusRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateOrderStatusRequest $request, int $id): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user || !$user->isAdmin()) {
                return response()->json([
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => 'Only administrators can update order status.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 403);
            }

            $validatedData = $request->validated();
            $status = $validatedData['status'];
            $reason = $validatedData['reason'] ?? null;

            $result = $this->orderService->updateOrderStatus($id, $status, $user, $reason);

            return response()->json([
                'data' => $result,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'message' => 'Order status updated successfully.',
                ],
            ], 200);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_STATUS_TRANSITION',
                    'message' => $e->getMessage(),
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'STATUS_UPDATE_ERROR',
                    'message' => $e->getMessage(),
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }
}
