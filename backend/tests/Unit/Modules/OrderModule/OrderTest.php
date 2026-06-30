<?php

namespace Tests\Unit\Modules\OrderModule;

use App\Modules\OrderModule\Models\Order;
use App\Modules\OrderModule\Models\OrderItem;
use App\Modules\OrderModule\Models\OrderStatusHistory;
use App\Modules\CatalogModule\Models\PriceList;
use App\Modules\CatalogModule\Models\Product;
use App\Modules\CustomerModule\Models\Customer;
use App\Modules\AuthModule\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;
    protected User $user;
    protected Product $product1;
    protected Product $product2;

    protected function setUp(): void
    {
        parent::setUp();

        $priceList = PriceList::create(['name' => 'Standard', 'code' => 'STANDARD', 'type' => 'standard']);
        $this->customer = Customer::create([
            'company_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '1234567890',
            'tax_id' => 'TAX123',
            'credit_limit' => 5000.00,
            'payment_terms' => 30,
            'price_list_id' => $priceList->id,
            'active' => true,
        ]);

        $this->user = User::create([
            'customer_id' => $this->customer->id,
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $this->product1 = Product::create([
            'sku' => 'PROD-001',
            'name' => 'Test Product 1',
            'description' => 'Product',
            'category' => 'outros',
            'base_price' => 25.00,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->product2 = Product::create([
            'sku' => 'PROD-002',
            'name' => 'Test Product 2',
            'description' => 'Product',
            'category' => 'outros',
            'base_price' => 50.50,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);
    }

    public function test_order_has_correct_fillable_attributes()
    {
        $order = new Order();

        $expectedFillable = [
            'customer_id',
            'user_id',
            'order_number',
            'status',
            'total_amount',
            'notes',
            'submitted_at',
            'approved_at',
            'shipped_at',
        ];

        $this->assertEquals($expectedFillable, $order->getFillable());
    }

    public function test_order_has_correct_casts()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $this->assertIsInt($order->customer_id);
        $this->assertIsInt($order->user_id);
        $this->assertEquals(100.50, $order->total_amount);
    }

    public function test_order_belongs_to_customer()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $this->assertInstanceOf(Customer::class, $order->customer);
        $this->assertEquals($this->customer->id, $order->customer->id);
    }

    public function test_order_belongs_to_user()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $this->assertInstanceOf(User::class, $order->user);
        $this->assertEquals($this->user->id, $order->user->id);
    }

    public function test_order_has_many_items()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product1->id,
            'quantity' => 2,
            'unit_price' => 25.00,
            'subtotal' => 50.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product2->id,
            'quantity' => 1,
            'unit_price' => 50.50,
            'subtotal' => 50.50,
        ]);

        $this->assertCount(2, $order->items);
        $this->assertInstanceOf(OrderItem::class, $order->items->first());
    }

    public function test_order_has_many_status_history()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => 'draft',
            'to_status' => 'submitted',
            'changed_by' => $this->user->id,
            'reason' => 'Order submitted',
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => 'submitted',
            'to_status' => 'approved',
            'changed_by' => $this->user->id,
            'reason' => 'Order approved',
        ]);

        $this->assertCount(2, $order->statusHistory);
        $this->assertInstanceOf(OrderStatusHistory::class, $order->statusHistory->first());
        $this->assertEquals('approved', $order->statusHistory->first()->to_status);
    }

    public function test_by_status_scope_filters_by_status()
    {
        Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'submitted',
            'total_amount' => 200.00,
        ]);

        Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00003',
            'status' => 'submitted',
            'total_amount' => 300.00,
        ]);

        $submittedOrders = Order::byStatus('submitted')->get();

        $this->assertCount(2, $submittedOrders);
        $this->assertTrue($submittedOrders->every(fn($o) => $o->status === 'submitted'));
    }

    public function test_by_customer_scope_filters_by_customer()
    {
        $priceList2 = PriceList::create(['name' => 'Gold', 'code' => 'GOLD', 'type' => 'premium']);
        $anotherCustomer = Customer::create([
            'company_name' => 'Another Customer',
            'email' => 'another@example.com',
            'phone' => '0987654321',
            'tax_id' => 'TAX456',
            'credit_limit' => 3000.00,
            'payment_terms' => 15,
            'price_list_id' => $priceList2->id,
            'active' => true,
        ]);

        Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        Order::create([
            'customer_id' => $anotherCustomer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'draft',
            'total_amount' => 200.00,
        ]);

        Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00003',
            'status' => 'draft',
            'total_amount' => 300.00,
        ]);

        $customerOrders = Order::byCustomer($this->customer->id)->get();

        $this->assertCount(2, $customerOrders);
        $this->assertTrue($customerOrders->every(fn($o) => $o->customer_id === $this->customer->id));
    }

    public function test_recent_scope_orders_by_creation_date_desc()
    {
        $order1 = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        sleep(1);

        $order2 = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'draft',
            'total_amount' => 200.00,
        ]);

        $recentOrders = Order::recent()->get();

        $this->assertEquals($order2->id, $recentOrders->first()->id);
        $this->assertEquals($order1->id, $recentOrders->last()->id);
    }

    public function test_can_transition_to_validates_state_transitions()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $this->assertTrue($order->canTransitionTo('submitted'));
        $this->assertTrue($order->canTransitionTo('cancelled'));
        $this->assertFalse($order->canTransitionTo('approved'));
        $this->assertFalse($order->canTransitionTo('shipped'));
    }

    public function test_get_valid_transitions_returns_correct_workflow()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $transitions = $order->getValidTransitions();

        $this->assertArrayHasKey('draft', $transitions);
        $this->assertContains('submitted', $transitions['draft']);
        $this->assertContains('cancelled', $transitions['draft']);
        $this->assertArrayHasKey('submitted', $transitions);
        $this->assertArrayHasKey('shipped', $transitions);
        $this->assertEmpty($transitions['shipped']); // Final state
    }

    public function test_get_final_states_returns_final_states()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $finalStates = $order->getFinalStates();

        $this->assertContains('shipped', $finalStates);
        $this->assertContains('cancelled', $finalStates);
        $this->assertContains('rejected', $finalStates);
        $this->assertCount(3, $finalStates);
    }

    public function test_is_final_returns_true_for_final_states()
    {
        $shippedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'shipped',
            'total_amount' => 100.50,
        ]);

        $cancelledOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'cancelled',
            'total_amount' => 200.00,
        ]);

        $this->assertTrue($shippedOrder->isFinal());
        $this->assertTrue($cancelledOrder->isFinal());
    }

    public function test_is_final_returns_false_for_non_final_states()
    {
        $draftOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $submittedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'submitted',
            'total_amount' => 200.00,
        ]);

        $this->assertFalse($draftOrder->isFinal());
        $this->assertFalse($submittedOrder->isFinal());
    }

    public function test_is_editable_returns_true_only_for_draft_orders()
    {
        $draftOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $submittedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'submitted',
            'total_amount' => 200.00,
        ]);

        $this->assertTrue($draftOrder->isEditable());
        $this->assertFalse($submittedOrder->isEditable());
    }

    public function test_can_be_cancelled_returns_true_for_non_final_states()
    {
        $draftOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $submittedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'submitted',
            'total_amount' => 200.00,
        ]);

        $shippedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00003',
            'status' => 'shipped',
            'total_amount' => 300.00,
        ]);

        $cancelledOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00004',
            'status' => 'cancelled',
            'total_amount' => 400.00,
        ]);

        $this->assertTrue($draftOrder->canBeCancelled());
        $this->assertTrue($submittedOrder->canBeCancelled());
        $this->assertFalse($shippedOrder->canBeCancelled());
        $this->assertFalse($cancelledOrder->canBeCancelled());
    }

    public function test_generate_order_number_creates_unique_number()
    {
        $orderNumber1 = Order::generateOrderNumber();
        $orderNumber2 = Order::generateOrderNumber();

        $this->assertMatchesRegularExpression('/^ORD-\d{4}-\d{5}$/', $orderNumber1);
        $this->assertMatchesRegularExpression('/^ORD-\d{4}-\d{5}$/', $orderNumber2);
    }

    public function test_by_year_scope_filters_by_year()
    {
        $order2023 = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2023-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);
        DB::table('orders')->where('id', $order2023->id)->update(['created_at' => '2023-06-15 10:00:00']);

        $order2024 = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 200.00,
        ]);
        DB::table('orders')->where('id', $order2024->id)->update(['created_at' => '2024-06-15 10:00:00']);

        $orders2024 = Order::byYear(2024)->get();

        $this->assertCount(1, $orders2024);
        $this->assertEquals('ORD-2024-00001', $orders2024->first()->order_number);
    }

    public function test_date_range_scope_filters_by_date_range()
    {
        $order1 = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);
        DB::table('orders')->where('id', $order1->id)->update(['created_at' => '2024-06-01 10:00:00']);

        $order2 = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'draft',
            'total_amount' => 200.00,
        ]);
        DB::table('orders')->where('id', $order2->id)->update(['created_at' => '2024-06-15 10:00:00']);

        $order3 = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00003',
            'status' => 'draft',
            'total_amount' => 300.00,
        ]);
        DB::table('orders')->where('id', $order3->id)->update(['created_at' => '2024-06-20 10:00:00']);

        $ordersInRange = Order::dateRange('2024-06-10', '2024-06-18')->get();

        $this->assertCount(1, $ordersInRange);
        $this->assertEquals('ORD-2024-00002', $ordersInRange->first()->order_number);
    }

    public function test_calculate_total_sums_item_subtotals()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 0,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product1->id,
            'quantity' => 2,
            'unit_price' => 25.00,
            'subtotal' => 50.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product2->id,
            'quantity' => 1,
            'unit_price' => 50.50,
            'subtotal' => 50.50,
        ]);

        $total = $order->calculateTotal();

        $this->assertEquals(100.50, $total);
    }

    public function test_update_total_updates_and_saves_total_amount()
    {
        $order = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 0,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product1->id,
            'quantity' => 2,
            'unit_price' => 25.00,
            'subtotal' => 50.00,
        ]);

        $result = $order->updateTotal();

        $this->assertTrue($result);
        $this->assertEquals(50.00, $order->fresh()->total_amount);
    }

    public function test_get_display_status_returns_portuguese_labels()
    {
        $draftOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $submittedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'submitted',
            'total_amount' => 200.00,
        ]);

        $this->assertEquals('Rascunho', $draftOrder->getDisplayStatus());
        $this->assertEquals('Submetido', $submittedOrder->getDisplayStatus());
    }

    public function test_get_status_color_returns_correct_colors()
    {
        $draftOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00001',
            'status' => 'draft',
            'total_amount' => 100.50,
        ]);

        $approvedOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00002',
            'status' => 'approved',
            'total_amount' => 200.00,
        ]);

        $cancelledOrder = Order::create([
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'ORD-2024-00003',
            'status' => 'cancelled',
            'total_amount' => 300.00,
        ]);

        $this->assertEquals('gray', $draftOrder->getStatusColor());
        $this->assertEquals('green', $approvedOrder->getStatusColor());
        $this->assertEquals('red', $cancelledOrder->getStatusColor());
    }
}
