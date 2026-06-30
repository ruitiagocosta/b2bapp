<?php

namespace App\Modules\OrderModule\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\OrderModule\Requests\CreateOrderRequest;
use App\Modules\OrderModule\Requests\UpdateOrderStatusRequest;
use App\Modules\OrderModule\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Order Controller
 *
 * Handles order API endpoints.
 */
class OrderController extends Controller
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
     * List orders based on user role.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Authentication required.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $filters = [
                'status' => $request->query('status'),
                'customer_id' => $request->query('customer_id'),
                'date_from' => $request->query('date_from'),
                'date_to' => $request->query('date_to'),
                'sort_by' => $request->query('sort_by', 'created_at'),
                'sort_dir' => $request->query('sort_dir', 'desc'),
            ];

            $perPage = min($request->query('per_page', 15), 100);
            $page = $request->query('page', 1);

            $orders = $this->orderService->getOrders($user, $filters, $perPage);

            // Transform orders for response
            $orderData = collect($orders->items())->map(function ($order) use ($user) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => [
                        'id' => $order->customer->id,
                        'company_name' => $order->customer->company_name,
                    ],
                    'status' => $order->status,
                    'display_status' => $order->getDisplayStatus() ?? 'Unknown',
                    'status_color' => $order->getStatusColor() ?? 'gray',
                    'total_amount' => (float) $order->total_amount,
                    'items_count' => $order->items_count ?? 0,
                    'created_by' => $order->user->name,
                    'created_at' => $order->created_at,
                    'submitted_at' => $order->submitted_at,
                    'approved_at' => $order->approved_at,
                    'shipped_at' => $order->shipped_at,
                    'permissions' => $this->orderService->getOrderPermissions($order, $user),
                ];
            })->toArray();

            return response()->json([
                'data' => $orderData,
                'meta' => [
                    'current_page' => $orders->currentPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                    'last_page' => $orders->lastPage(),
                    'filters' => $filters,
                ],
                'links' => [
                    'first' => $orders->url(1),
                    'last' => $orders->url($orders->lastPage()),
                    'prev' => $orders->previousPageUrl(),
                    'next' => $orders->nextPageUrl(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'ORDERS_ERROR',
                    'message' => 'An error occurred while fetching orders.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Get order details.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Authentication required.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $orderDetails = $this->orderService->getOrderDetails($id, $user);

            // Add permissions using the order already fetched with all relationships loaded
            $orderDetails['permissions'] = $this->orderService->getOrderPermissions($orderDetails, $user);

            return response()->json([
                'data' => $orderDetails,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => [
                    'code' => 'ORDER_NOT_FOUND',
                    'message' => 'The requested order does not exist.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'ORDER_ERROR',
                    'message' => $e->getMessage(),
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], $e->getMessage() === 'Access denied.' ? 403 : 500);
        }
    }

    /**
     * Create new order.
     *
     * @param CreateOrderRequest $request
     * @return JsonResponse
     */
    public function store(CreateOrderRequest $request): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Authentication required.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $order = $this->orderService->createOrder($request->validated(), $user);

            return response()->json([
                'data' => $order->toArray(),
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'message' => 'Order created successfully. Order is in draft status.',
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'ORDER_CREATE_ERROR',
                    'message' => $e->getMessage(),
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 400); // 400 for validation errors, 500 for system errors
        }
    }

    /**
     * Update order items and notes.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'Authentication required.'],
                    'meta'  => ['timestamp' => now()->toIso8601String()],
                ], 401);
            }

            $validated = $request->validate([
                'items'              => 'required|array|min:1',
                'items.*.product_id' => 'required|integer|exists:products,id',
                'items.*.quantity'   => 'required|integer|min:1',
                'items.*.unit_price' => 'required|numeric|min:0',
                'notes'              => 'nullable|string|max:1000',
                'customer_id'        => 'sometimes|integer|exists:customers,id',
            ]);

            $order = $this->orderService->updateOrder($id, $validated, $user);

            return response()->json([
                'data' => $order->toArray(),
                'meta' => ['timestamp' => now()->toIso8601String(), 'message' => 'Order updated successfully.'],
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Validation failed.', 'errors' => $e->errors()],
                'meta'  => ['timestamp' => now()->toIso8601String()],
            ], 422);

        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'Access denied') ? 403 : 400;
            return response()->json([
                'error' => ['code' => 'ORDER_UPDATE_ERROR', 'message' => $e->getMessage()],
                'meta'  => ['timestamp' => now()->toIso8601String()],
            ], $status);
        }
    }

    /**
     * Submit order for approval.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function submit(Request $request, int $id): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Authentication required.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $result = $this->orderService->submitOrder($id, $user);

            return response()->json([
                'data' => $result,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'ORDER_SUBMIT_ERROR',
                    'message' => $e->getMessage(),
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 400);
        }
    }

    /**
     * Cancel order.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Authentication required.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $reason = $request->input('reason');
            $result = $this->orderService->cancelOrder($id, $user, $reason);

            return response()->json([
                'data' => $result,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'ORDER_CANCEL_ERROR',
                    'message' => $e->getMessage(),
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 400);
        }
    }

    /**
     * Get order statistics.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function statistics(Request $request): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();

            if (!$user) {
                return response()->json([
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => 'Authentication required.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 401);
            }

            $statistics = $this->orderService->getOrderStatistics($user);

            return response()->json([
                'data' => $statistics,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'STATISTICS_ERROR',
                    'message' => 'An error occurred while fetching statistics.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Get status workflow information.
     *
     * @return JsonResponse
     */
    public function workflow(): JsonResponse
    {
        try {
            $workflow = $this->orderService->getStatusWorkflow();

            return response()->json([
                'data' => $workflow,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'WORKFLOW_ERROR',
                    'message' => 'An error occurred while fetching workflow information.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }
}