<?php

namespace Tests\Unit\Modules\CatalogModule;

use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\CatalogModule\Services\ProductService;
use App\Modules\CatalogModule\Services\PricingService;
use App\Modules\CatalogModule\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use Mockery;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ProductService $productService;
    protected $productRepositoryMock;
    protected $pricingServiceMock;
    protected $inventoryServiceMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->productRepositoryMock = Mockery::mock(ProductRepositoryInterface::class);
        $this->pricingServiceMock = Mockery::mock(PricingService::class);
        $this->inventoryServiceMock = Mockery::mock(InventoryService::class);

        $this->productService = new ProductService(
            $this->productRepositoryMock,
            $this->pricingServiceMock,
            $this->inventoryServiceMock
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_get_products_returns_paginated_results()
    {
        $products = collect([
            Product::create([
                'sku' => 'TEST-001',
                'name' => 'Test Product 1',
                'description' => 'Product 1',
                'category' => 'papel_a4',
                'base_price' => 99.99,
                'unit' => 'unidade',
                'stock_quantity' => 100,
                'min_stock_level' => 10,
                'active' => true,
            ])
        ]);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $products,
            1,
            15,
            1
        );

        $this->productRepositoryMock
            ->shouldReceive('getActiveWithFilters')
            ->with([], 15)
            ->andReturn($paginator);

        $result = $this->productService->getProducts();

        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $result);
        $this->assertCount(1, $result->items());
    }

    public function test_get_products_includes_customer_pricing()
    {
        $product = Product::create([
            'sku' => 'TEST-001',
            'name' => 'Test Product',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $products = collect([$product]);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $products,
            1,
            15,
            1
        );

        $this->productRepositoryMock
            ->shouldReceive('getActiveWithFilters')
            ->with([], 15)
            ->andReturn($paginator);

        $this->pricingServiceMock
            ->shouldReceive('getProductPrice')
            ->with($product, 1)
            ->andReturn([
                'customer_price' => 89.99,
                'price_list_name' => 'GOLD',
            ]);

        $result = $this->productService->getProducts([], 1);

        $this->assertEquals(89.99, $result->items()[0]['customer_price']);
        $this->assertEquals('GOLD', $result->items()[0]['price_tier']);
    }

    public function test_search_products_returns_matching_results()
    {
        $products = collect([
            Product::create([
                'sku' => 'SEARCH-001',
                'name' => 'Wireless Mouse',
                'description' => 'Wireless mouse',
                'category' => 'outros',
                'base_price' => 99.99,
                'unit' => 'unidade',
                'stock_quantity' => 100,
                'min_stock_level' => 10,
                'active' => true,
            ])
        ]);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $products,
            1,
            15,
            1
        );

        $this->productRepositoryMock
            ->shouldReceive('search')
            ->with('Mouse', [], 15)
            ->andReturn($paginator);

        $result = $this->productService->searchProducts('Mouse');

        $this->assertCount(1, $result->items());
        $this->assertEquals('Wireless Mouse', $result->items()[0]['name']);
    }

    public function test_get_product_details_returns_product_with_pricing()
    {
        $product = Product::create([
            'sku' => 'DETAILS-001',
            'name' => 'Details Product',
            'description' => 'Product',
            'category' => 'bobines',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->productRepositoryMock
            ->shouldReceive('findWithPricing')
            ->with(1, null)
            ->andReturn([
                'id' => 1,
                'name' => 'Details Product',
                'base_price' => 99.99,
            ]);

        $result = $this->productService->getProductDetails(1);

        $this->assertIsArray($result);
        $this->assertEquals('Details Product', $result['name']);
    }

    public function test_create_product_invalidates_cache()
    {
        Cache::put('products:list*', 'cached_data');

        $this->productRepositoryMock
            ->shouldReceive('create')
            ->with([
                'sku' => 'NEW-001',
                'name' => 'New Product',
            ])
            ->andReturn(Product::create([
                'sku' => 'NEW-001',
                'name' => 'New Product',
                'description' => 'Product',
                'category' => 'outros',
                'base_price' => 99.99,
                'unit' => 'unidade',
                'stock_quantity' => 100,
                'min_stock_level' => 10,
                'active' => true,
            ]));

        $this->productService->createProduct([
            'sku' => 'NEW-001',
            'name' => 'New Product',
        ]);

        $this->assertNull(Cache::get('products:list*'));
    }

    public function test_update_product_invalidates_related_caches()
    {
        Cache::put('products:list*', 'cached_data');
        Cache::put('product:1*', 'product_cache');

        $product = Product::create([
            'sku' => 'UPDATE-001',
            'name' => 'Update Product',
            'description' => 'Product',
            'category' => 'papel_a4',
            'base_price' => 99.99,
            'unit' => 'unidade',
            'stock_quantity' => 100,
            'min_stock_level' => 10,
            'active' => true,
        ]);

        $this->productRepositoryMock
            ->shouldReceive('update')
            ->with(1, ['name' => 'Updated Name'])
            ->andReturn($product);

        $this->productService->updateProduct(1, ['name' => 'Updated Name']);

        $this->assertNull(Cache::get('products:list*'));
        $this->assertNull(Cache::get('product:1*'));
    }

    public function test_delete_product_invalidates_caches()
    {
        Cache::put('products:list*', 'cached_data');
        Cache::put('product:1*', 'product_cache');

        $this->productRepositoryMock
            ->shouldReceive('delete')
            ->with(1)
            ->andReturn(true);

        $result = $this->productService->deleteProduct(1);

        $this->assertTrue($result);
        $this->assertNull(Cache::get('products:list*'));
        $this->assertNull(Cache::get('product:1*'));
    }

    public function test_get_products_by_category_filters_correctly()
    {
        $products = collect([
            Product::create([
                'sku' => 'CAT-001',
                'name' => 'Category Product',
                'description' => 'Product',
                'category' => 'papel_a4',
                'base_price' => 99.99,
                'unit' => 'unidade',
                'stock_quantity' => 100,
                'min_stock_level' => 10,
                'active' => true,
            ])
        ]);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $products,
            1,
            15,
            1
        );

        $this->productRepositoryMock
            ->shouldReceive('getByCategory')
            ->with('papel_a4', [], 15)
            ->andReturn($paginator);

        $result = $this->productService->getProductsByCategory('papel_a4');

        $this->assertCount(1, $result->items());
        $this->assertEquals('papel_a4', $result->items()[0]['category']);
    }

    public function test_get_low_stock_products_returns_collection()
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
        $products = \Illuminate\Database\Eloquent\Collection::make([$product]);

        $this->productRepositoryMock
            ->shouldReceive('getLowStockProducts')
            ->andReturn($products);

        $result = $this->productService->getLowStockProducts();

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(1, $result);
    }

    public function test_get_inventory_summary_delegates_to_inventory_service()
    {
        $expectedSummary = [
            'total_products' => 100,
            'total_value' => 10000.00,
            'low_stock_count' => 5,
        ];

        $this->inventoryServiceMock
            ->shouldReceive('getInventorySummary')
            ->andReturn($expectedSummary);

        $result = $this->productService->getInventorySummary();

        $this->assertEquals($expectedSummary, $result);
    }

    public function test_validate_productavailability_all_valid_items()
    {
        $items = [
            ['product_id' => 1, 'quantity' => 10],
        ];

        $this->inventoryServiceMock
            ->shouldReceive('getStockStatus')
            ->with(1)
            ->andReturn([
                'is_in_stock' => true,
                'is_low_stock' => false,
                'stock_quantity' => 100,
            ]);

        $this->inventoryServiceMock
            ->shouldReceive('hasStock')
            ->with(1, 10)
            ->andReturn(true);

        $result = $this->productService->validateProductAvailability($items);

        $this->assertTrue($result['valid']);
        $this->assertEmpty($result['unavailable_items']);
        $this->assertEmpty($result['warnings']);
    }

    public function test_validate_productavailability_out_of_stock()
    {
        $items = [
            ['product_id' => 1, 'quantity' => 10],
        ];

        $this->inventoryServiceMock
            ->shouldReceive('getStockStatus')
            ->with(1)
            ->andReturn([
                'is_in_stock' => false,
                'is_low_stock' => false,
                'stock_quantity' => 0,
            ]);

        $result = $this->productService->validateProductAvailability($items);

        $this->assertFalse($result['valid']);
        $this->assertCount(1, $result['unavailable_items']);
        $this->assertEquals('Product is out of stock', $result['unavailable_items'][0]['message']);
    }

    public function test_validate_productavailability_insufficient_stock()
    {
        $items = [
            ['product_id' => 1, 'quantity' => 50],
        ];

        $this->inventoryServiceMock
            ->shouldReceive('getStockStatus')
            ->with(1)
            ->andReturn([
                'is_in_stock' => true,
                'is_low_stock' => false,
                'stock_quantity' => 20,
            ]);

        $this->inventoryServiceMock
            ->shouldReceive('hasStock')
            ->with(1, 50)
            ->andReturn(false);

        $result = $this->productService->validateProductAvailability($items);

        $this->assertFalse($result['valid']);
        $this->assertCount(1, $result['unavailable_items']);
        $this->assertStringContainsString('Insufficient stock', $result['unavailable_items'][0]['message']);
    }

    public function test_validate_productavailability_low_stock_warning()
    {
        $items = [
            ['product_id' => 1, 'quantity' => 5],
        ];

        $this->inventoryServiceMock
            ->shouldReceive('getStockStatus')
            ->with(1)
            ->andReturn([
                'is_in_stock' => true,
                'is_low_stock' => true,
                'stock_quantity' => 8,
            ]);

        $this->inventoryServiceMock
            ->shouldReceive('hasStock')
            ->with(1, 5)
            ->andReturn(true);

        $result = $this->productService->validateProductAvailability($items);

        $this->assertTrue($result['valid']);
        $this->assertCount(1, $result['warnings']);
        $this->assertStringContainsString('low on stock', $result['warnings'][0]['message']);
    }

    public function test_validate_productavailability_product_not_found()
    {
        $items = [
            ['product_id' => 999, 'quantity' => 10],
        ];

        $this->inventoryServiceMock
            ->shouldReceive('getStockStatus')
            ->with(999)
            ->andThrow(new \Exception('Product not found'));

        $result = $this->productService->validateProductAvailability($items);

        $this->assertFalse($result['valid']);
        $this->assertCount(1, $result['unavailable_items']);
        $this->assertEquals('Product not found or unavailable', $result['unavailable_items'][0]['message']);
    }

    public function test_reserve_stock_for_order()
    {
        $items = [
            ['product_id' => 1, 'quantity' => 10],
            ['product_id' => 2, 'quantity' => 5],
        ];

        $this->inventoryServiceMock
            ->shouldReceive('reserveStock')
            ->with(1, 10, 100)
            ->once();

        $this->inventoryServiceMock
            ->shouldReceive('reserveStock')
            ->with(2, 5, 100)
            ->once();

        $result = $this->productService->reserveStockForOrder($items, 100);

        $this->assertTrue($result);
    }

    public function test_get_categories_returns_available_categories()
    {
        $categories = $this->productService->getCategories();

        $this->assertIsArray($categories);
        $this->assertArrayHasKey('papel_a4', $categories);
        $this->assertArrayHasKey('bobines', $categories);
        $this->assertArrayHasKey('envelopes', $categories);
        $this->assertArrayHasKey('outros', $categories);
        $this->assertEquals('Papel A4', $categories['papel_a4']);
        $this->assertEquals('Bobines', $categories['bobines']);
    }
}
