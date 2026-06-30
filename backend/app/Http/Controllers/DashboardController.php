<?php

namespace App\Http\Controllers;

use App\Modules\CatalogModule\Models\Product;
use App\Modules\OrderModule\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $user = Auth::guard('sanctum')->user();

        $isAdmin = $user->isAdmin();
        $customerId = $isAdmin ? null : optional($user->customer)->id;

        $ordersQuery     = $isAdmin ? Order::query() : Order::where('customer_id', $customerId);
        $prevMonthQuery  = (clone $ordersQuery)->whereBetween('created_at', [now()->subMonths(2)->startOfMonth(), now()->subMonth()->startOfMonth()]);
        $thisMonthQuery  = (clone $ordersQuery)->whereBetween('created_at', [now()->startOfMonth(), now()]);

        $totalOrders   = (clone $ordersQuery)->count();
        $pendingOrders = (clone $ordersQuery)->whereIn('status', ['submitted', 'approved'])->count();
        $revenue       = (clone $ordersQuery)->whereIn('status', ['approved', 'shipped'])->sum('total_amount');

        $ordersThisMonth = $thisMonthQuery->count();
        $ordersPrevMonth = $prevMonthQuery->count();
        $ordersChange    = $this->percentageChange($ordersPrevMonth, $ordersThisMonth);

        $revenueThisMonth = (clone $ordersQuery)->whereBetween('created_at', [now()->startOfMonth(), now()])
            ->whereIn('status', ['approved', 'shipped'])->sum('total_amount');
        $revenuePrevMonth = (clone $ordersQuery)->whereBetween('created_at', [now()->subMonths(2)->startOfMonth(), now()->subMonth()->startOfMonth()])
            ->whereIn('status', ['approved', 'shipped'])->sum('total_amount');
        $revenueChange = $this->percentageChange($revenuePrevMonth, $revenueThisMonth);

        $activeProducts = $isAdmin ? Product::where('active', true)->count() : null;

        $recentOrders = (clone $ordersQuery)
            ->with('customer:id,company_name')
            ->latest()
            ->limit(8)
            ->get();

        $recentActivity = $recentOrders->map(function (Order $order) {
            return [
                'icon'       => $this->statusIcon($order->status),
                'title'      => "Order {$order->order_number}" . ($order->customer ? " — {$order->customer->company_name}" : ''),
                'created_at' => $order->created_at->toIso8601String(),
            ];
        })->values()->all();

        return response()->json([
            'data' => [
                'total_orders'    => $totalOrders,
                'orders_change'   => $ordersChange,
                'revenue'         => (float) $revenue,
                'revenue_change'  => $revenueChange,
                'active_products' => $activeProducts,
                'products_change' => '+0%',
                'pending_orders'  => $pendingOrders,
                'recent_activity' => $recentActivity,
                'user_role'       => $user->role,
            ],
            'meta' => ['timestamp' => now()->toIso8601String()],
        ]);
    }

    private function percentageChange(float|int $previous, float|int $current): string
    {
        if ($previous == 0) {
            return $current > 0 ? '+100%' : '0%';
        }

        $change = (($current - $previous) / $previous) * 100;
        $formatted = abs(round($change)) . '%';

        return $change >= 0 ? "+{$formatted}" : "-{$formatted}";
    }

    private function statusIcon(string $status): string
    {
        return match ($status) {
            'draft'     => '📝',
            'submitted' => '📤',
            'approved'  => '✅',
            'shipped'   => '🚚',
            'delivered' => '📦',
            'cancelled' => '❌',
            default     => '📄',
        };
    }
}
