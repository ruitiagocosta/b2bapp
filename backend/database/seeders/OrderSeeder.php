<?php

namespace Database\Seeders;

use App\Modules\OrderModule\Models\Order;
use App\Modules\OrderModule\Models\OrderItem;
use App\Modules\OrderModule\Models\OrderStatusHistory;
use App\Modules\CustomerModule\Models\Customer;
use App\Modules\AuthModule\Models\User;
use App\Modules\CatalogModule\Models\Product;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing data
        $customers = Customer::active()->with('users')->get();
        $products = Product::active()->get();

        if ($customers->isEmpty() || $products->isEmpty()) {
            $this->command->error('No customers or products found. Please run other seeders first.');
            return;
        }

        $this->command->info('Creating sample orders...');

        // Create orders in various statuses
        $orderTemplates = [
            [
                'status' => 'draft',
                'items_count' => 2,
                'notes' => 'Draft order for testing',
            ],
            [
                'status' => 'submitted',
                'items_count' => 3,
                'notes' => 'Pending approval',
            ],
            [
                'status' => 'approved',
                'items_count' => 2,
                'notes' => 'Approved and ready for processing',
            ],
            [
                'status' => 'processing',
                'items_count' => 4,
                'notes' => 'Currently being processed',
            ],
            [
                'status' => 'shipped',
                'items_count' => 1,
                'notes' => 'Shipped to customer',
            ],
            [
                'status' => 'cancelled',
                'items_count' => 1,
                'notes' => 'Cancelled by customer request',
            ],
        ];

        foreach ($orderTemplates as $template) {
            $this->createSampleOrder($template, $customers, $products);
        }

        $this->command->info('Sample orders created successfully.');
        $this->command->info('Orders created: ' . count($orderTemplates));
    }

    /**
     * Create a sample order.
     *
     * @param array $template
     * @param \Illuminate\Database\Eloquent\Collection $customers
     * @param \Illuminate\Database\Eloquent\Collection $products
     * @return void
     */
    protected function createSampleOrder(array $template, $customers, $products): void
    {
        // Pick random customer
        $customer = $customers->random();
        $user = $customer->users->first() ?? $customers->first()->users->first();

        // Generate order number
        $year = now()->format('Y');
        $orderCount = Order::whereYear('created_at', now()->year)->count() + 1;
        $orderNumber = sprintf('ORD-%s-%05d', $year, $orderCount);

        // Create order
        $order = Order::create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'order_number' => $orderNumber,
            'status' => $template['status'],
            'total_amount' => 0, // Will be calculated
            'notes' => $template['notes'],
        ]);

        // Add order items
        $totalAmount = 0;
        $itemsCount = min($template['items_count'], 4); // Max 4 items per order

        for ($i = 0; $i < $itemsCount; $i++) {
            $product = $products->random();

            // Get customer-specific price
            $unitPrice = $product->getEffectivePrice($customer->price_list_id);
            $quantity = rand(1, 10); // Random quantity 1-10
            $subtotal = $unitPrice * $quantity;

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ]);

            $totalAmount += $subtotal;

            // Update product stock (simulate)
            $product->stock_quantity = max(0, $product->stock_quantity - $quantity);
            $product->save();
        }

        // Update order total
        $order->total_amount = $totalAmount;
        $order->save();

        // Set timestamps based on status
        $this->setOrderTimestamps($order);

        // Create status history
        $this->createOrderHistory($order);

        $this->command->info("Created order: {$order->order_number} ({$order->status})");
    }

    /**
     * Set timestamps based on order status.
     *
     * @param Order $order
     * @return void
     */
    protected function setOrderTimestamps(Order $order): void
    {
        $now = now();

        switch($order->status) {
            case 'draft':
                // No timestamps for draft
                break;
            case 'submitted':
                $order->submitted_at = $now;
                break;
            case 'approved':
                $order->submitted_at = $now;
                $order->approved_at = $now;
                break;
            case 'processing':
                $order->submitted_at = $now;
                $order->approved_at = now()->subDay();
                break;
            case 'shipped':
                $order->submitted_at = $now->subDays(2);
                $order->approved_at = $now->subDay();
                $order->shipped_at = $now;
                break;
            case 'cancelled':
                $order->submitted_at = $now->subDay();
                break;
            case 'rejected':
                $order->submitted_at = $now;
                break;
        }
    }

    /**
     * Create status history for order.
     *
     * @param Order $order
     * @return void
     */
    protected function createOrderHistory(Order $order): void
    {
        // Initial draft status
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => 'draft',
            'changed_by' => $order->user_id,
            'reason' => 'Order created',
        ]);

        // Add subsequent status changes
        if ($order->status !== 'draft') {
            $statuses = ['submitted', 'approved', 'processing', 'shipped', 'cancelled', 'rejected'];
            $reachedStatus = false;

            foreach ($statuses as $status) {
                if ($reachedStatus) break;
                if ($status === $order->status) {
                    $reachedStatus = true;
                }

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => $this->getPreviousStatus($status),
                    'to_status' => $status,
                    'changed_by' => 1, // Admin user
                    'reason' => $this->getStatusChangeReason($status),
                ]);
            }
        }
    }

    /**
     * Get previous status in workflow.
     *
     * @param string $currentStatus
     * @return string|null
     */
    protected function getPreviousStatus(string $currentStatus): ?string
    {
        $workflow = [
            'submitted' => 'draft',
            'approved' => 'submitted',
            'processing' => 'approved',
            'shipped' => 'processing',
            'cancelled' => null, // Can cancel from most states
            'rejected' => 'submitted',
        ];

        return $workflow[$currentStatus] ?? null;
    }

    /**
     * Get reason for status change.
     *
     * @param string $status
     * @return string
     */
    protected function getStatusChangeReason(string $status): string
    {
        return match($status) {
            'submitted' => 'Order submitted for approval',
            'approved' => 'Order approved for processing',
            'processing' => 'Order moved to processing',
            'shipped' => 'Order shipped to customer',
            'cancelled' => 'Order cancelled',
            'rejected' => 'Order rejected',
            default => 'Status updated',
        };
    }
}
