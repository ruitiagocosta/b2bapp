<?php

namespace Tests\Unit\Modules\CatalogModule;

use App\Modules\CatalogModule\Models\PriceList;
use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Models\PriceListItem;
use App\Modules\CatalogModule\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_has_correct_fillable_attributes()
    {
        $product = new Product();

        $expectedFillable = [
            'sku',
            'name',
            'description',
            'category',
            'base_price',
            'unit',
            'stock_quantity',
            'min_stock_level',
            'active',
        ];

        $this->assertEquals($expectedFillable, $product->getFillable());
    }

    public function test_product_has_correct_casts()
    {
        $product = Product::create([
            'sku' => 'TEST-001',
            'name' => 'Test Product',
            'description' => 'A test product',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => 1,
        ]);

        $this->assertEquals(99.99, $product->base_price);
        $this->assertIsInt($product->stock_quantity);
        $this->assertIsInt($product->min_stock_level);
        $this->assertIsBool($product->active);
    }

    public function test_product_has_many_price_list_items()
    {
        $pl1 = PriceList::create(['name' => 'Standard', 'code' => 'STANDARD', 'type' => 'standard']);
        $pl2 = PriceList::create(['name' => 'Gold', 'code' => 'GOLD', 'type' => 'premium']);
        $product = Product::create([
            'sku' => 'TEST-001',
            'name' => 'Test Product',
            'description' => 'A test product',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $priceListItem1 = PriceListItem::create([
            'product_id' => $product->id,
            'price_list_id' => $pl1->id,
            'price' => 89.99,
        ]);

        $priceListItem2 = PriceListItem::create([
            'product_id' => $product->id,
            'price_list_id' => $pl2->id,
            'price' => 79.99,
        ]);

        $this->assertCount(2, $product->priceListItems);
        $this->assertEquals($priceListItem1->id, $product->priceListItems->first()->id);
        $this->assertInstanceOf(PriceListItem::class, $product->priceListItems->first());
    }

    public function test_product_has_many_stock_movements()
    {
        $product = Product::create([
            'sku' => 'TEST-001',
            'name' => 'Test Product',
            'description' => 'A test product',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $stockMovement1 = StockMovement::create([
            'product_id' => $product->id,
            'quantity' => 50,
            'type' => 'in',
            'reason' => 'Purchase',
        ]);

        $stockMovement2 = StockMovement::create([
            'product_id' => $product->id,
            'quantity' => 10,
            'type' => 'out',
            'reason' => 'Sale',
        ]);

        $this->assertCount(2, $product->stockMovements);
        $this->assertEquals($stockMovement1->id, $product->stockMovements->first()->id);
        $this->assertInstanceOf(StockMovement::class, $product->stockMovements->first());
    }

    public function test_active_scope_filters_active_products()
    {
        Product::create([
            'sku' => 'ACTIVE-001',
            'name' => 'Active Product 1',
            'description' => 'Active product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'INACTIVE-001',
            'name' => 'Inactive Product',
            'description' => 'Inactive product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => false,
        ]);

        Product::create([
            'sku' => 'ACTIVE-002',
            'name' => 'Active Product 2',
            'description' => 'Active product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $activeProducts = Product::active()->get();

        $this->assertCount(2, $activeProducts);
        $this->assertTrue($activeProducts->every('active'));
    }

    public function test_available_scope_filters_products_in_stock()
    {
        Product::create([
            'sku' => 'IN-STOCK-001',
            'name' => 'In Stock Product',
            'description' => 'Product in stock',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 50,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'OUT-OF-STOCK-001',
            'name' => 'Out of Stock Product',
            'description' => 'Product out of stock',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 0,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $availableProducts = Product::available()->get();

        $this->assertCount(1, $availableProducts);
        $this->assertEquals('IN-STOCK-001', $availableProducts->first()->sku);
    }

    public function test_by_category_scope_filters_by_category()
    {
        Product::create([
            'sku' => 'CAT-001',
            'name' => 'Category 1 Product',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'CAT-002',
            'name' => 'Category 2 Product',
            'description' => 'Product',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'CAT-003',
            'name' => 'Another Papel A4',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $papelProducts = Product::byCategory('papel_a4')->get();

        $this->assertCount(2, $papelProducts);
        $this->assertTrue($papelProducts->every(fn($p) => $p->category === 'papel_a4'));
    }

    public function test_search_scope_finds_by_name()
    {
        Product::create([
            'sku' => 'SEARCH-001',
            'name' => 'Wireless Mouse',
            'description' => 'A wireless mouse',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'SEARCH-002',
            'name' => 'Mechanical Keyboard',
            'description' => 'A mechanical keyboard',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'SEARCH-003',
            'name' => 'USB Cable',
            'description' => 'A USB cable',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $results = Product::search('Mouse')->get();

        $this->assertCount(1, $results);
        $this->assertEquals('Wireless Mouse', $results->first()->name);
    }

    public function test_search_scope_finds_by_sku()
    {
        Product::create([
            'sku' => 'SKU-TEST-123',
            'name' => 'Test Product',
            'description' => 'A test product',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'SKU-OTHER-456',
            'name' => 'Other Product',
            'description' => 'Another product',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $results = Product::search('TEST-123')->get();

        $this->assertCount(1, $results);
        $this->assertEquals('SKU-TEST-123', $results->first()->sku);
    }

    public function test_search_scope_finds_by_description()
    {
        Product::create([
            'sku' => 'SEARCH-001',
            'name' => 'Product One',
            'description' => 'A high-performance wireless gaming mouse',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'SEARCH-002',
            'name' => 'Product Two',
            'description' => 'A standard office mouse',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $results = Product::search('gaming')->get();

        $this->assertCount(1, $results);
        $this->assertEquals('Product One', $results->first()->name);
    }

    public function test_is_in_stock_returns_true_when_sufficient_quantity()
    {
        $product = Product::create([
            'sku' => 'STOCK-001',
            'name' => 'Stock Test Product',
            'description' => 'Product',
            'category' => 'envelopes',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->assertTrue($product->isInStock(50));
        $this->assertTrue($product->isInStock(100));
    }

    public function test_is_in_stock_returns_false_when_insufficient_quantity()
    {
        $product = Product::create([
            'sku' => 'STOCK-001',
            'name' => 'Stock Test Product',
            'description' => 'Product',
            'category' => 'envelopes',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 50,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->assertFalse($product->isInStock(51));
        $this->assertFalse($product->isInStock(100));
    }

    public function test_is_low_stock_returns_true_when_below_min_level()
    {
        $product = Product::create([
            'sku' => 'LOW-001',
            'name' => 'Low Stock Product',
            'description' => 'Product',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 5,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->assertTrue($product->isLowStock());
    }

    public function test_is_low_stock_returns_false_when_above_min_level()
    {
        $product = Product::create([
            'sku' => 'NORMAL-001',
            'name' => 'Normal Stock Product',
            'description' => 'Product',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 50,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->assertFalse($product->isLowStock());
    }

    public function test_get_availability_status_returns_inactive_for_inactive_products()
    {
        $product = Product::create([
            'sku' => 'INACTIVE-001',
            'name' => 'Inactive Product',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => false,
        ]);

        $this->assertEquals('inactive', $product->getAvailabilityStatus());
    }

    public function test_get_availability_status_returns_out_of_stock_when_zero_quantity()
    {
        $product = Product::create([
            'sku' => 'OOS-001',
            'name' => 'Out of Stock Product',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 0,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->assertEquals('out_of_stock', $product->getAvailabilityStatus());
    }

    public function test_get_availability_status_returns_low_stock_when_below_min()
    {
        $product = Product::create([
            'sku' => 'LOW-001',
            'name' => 'Low Stock Product',
            'description' => 'Product',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 5,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->assertEquals('low_stock', $product->getAvailabilityStatus());
    }

    public function test_get_availability_status_returns_available_when_in_stock()
    {
        $product = Product::create([
            'sku' => 'AVAIL-001',
            'name' => 'Available Product',
            'description' => 'Product',
            'category' => 'envelopes',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 50,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->assertEquals('available', $product->getAvailabilityStatus());
    }

    public function test_get_price_for_list_returns_correct_price()
    {
        $pl = PriceList::create(['name' => 'Standard', 'code' => 'STANDARD', 'type' => 'standard']);
        $product = Product::create([
            'sku' => 'PRICE-001',
            'name' => 'Price Test Product',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        PriceListItem::create([
            'product_id' => $product->id,
            'price_list_id' => $pl->id,
            'price' => 89.99,
        ]);

        $price = $product->getPriceForList($pl->id);

        $this->assertEquals(89.99, $price);
    }

    public function test_get_price_for_list_returns_null_when_not_found()
    {
        $product = Product::create([
            'sku' => 'PRICE-001',
            'name' => 'Price Test Product',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $price = $product->getPriceForList(999);

        $this->assertNull($price);
    }

    public function test_get_effective_price_returns_price_list_price_when_available()
    {
        $pl = PriceList::create(['name' => 'Standard', 'code' => 'STANDARD', 'type' => 'standard']);
        $product = Product::create([
            'sku' => 'EFFECTIVE-001',
            'name' => 'Effective Price Product',
            'description' => 'Product',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        PriceListItem::create([
            'product_id' => $product->id,
            'price_list_id' => $pl->id,
            'price' => 79.99,
        ]);

        $effectivePrice = $product->getEffectivePrice($pl->id);

        $this->assertEquals(79.99, $effectivePrice);
    }

    public function test_get_effective_price_falls_back_to_base_price()
    {
        $product = Product::create([
            'sku' => 'FALLBACK-001',
            'name' => 'Fallback Price Product',
            'description' => 'Product',
            'category' => 'envelopes',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $effectivePrice = $product->getEffectivePrice(999);

        $this->assertEquals(99.99, $effectivePrice);
    }

    public function test_get_effective_price_returns_base_price_when_no_list_provided()
    {
        $product = Product::create([
            'sku' => 'NOPARAM-001',
            'name' => 'No Param Product',
            'description' => 'Product',
            'category' => 'outros',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $effectivePrice = $product->getEffectivePrice();

        $this->assertEquals(99.99, $effectivePrice);
    }
}
