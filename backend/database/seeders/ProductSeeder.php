<?php

namespace Database\Seeders;

use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Models\PriceListItem;
use App\Modules\CatalogModule\Models\PriceList;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get price lists
        $standardPriceList = PriceList::where('code', 'STANDARD')->first();
        $goldPriceList = PriceList::where('code', 'GOLD')->first();
        $platinumPriceList = PriceList::where('code', 'PLATINUM')->first();

        if (!$standardPriceList || !$goldPriceList || !$platinumPriceList) {
            $this->command->error('Price lists not found. Please run PriceListSeeder first.');
            return;
        }

        // Sample paper products
        $products = [
            // A4 Paper Products
            [
                'sku' => 'RES-A4-80G',
                'name' => 'Resmas A4 80g',
                'description' => 'Papel A4 80g/m² - pacote de 500 folhas',
                'category' => 'papel_a4',
                'base_price' => 4.50,
                'unit' => 'resma',
                'stock_quantity' => 150,
                'min_stock_level' => 20,
                'active' => true,
            ],
            [
                'sku' => 'RES-A4-80G-PREMIUM',
                'name' => 'Resmas A4 80g Premium',
                'description' => 'Papel A4 premium 80g/m² - pacote de 500 folhas',
                'category' => 'papel_a4',
                'base_price' => 5.75,
                'unit' => 'resma',
                'stock_quantity' => 100,
                'min_stock_level' => 15,
                'active' => true,
            ],
            [
                'sku' => 'RES-A4-70G',
                'name' => 'Resmas A4 70g',
                'description' => 'Papel A4 70g/m² - pacote de 500 folhas',
                'category' => 'papel_a4',
                'base_price' => 3.95,
                'unit' => 'resma',
                'stock_quantity' => 200,
                'min_stock_level' => 25,
                'active' => true,
            ],

            // Bobines (Reels)
            [
                'sku' => 'BOB-A4-90G',
                'name' => 'Bobina A4 90g 500m',
                'description' => 'Bobina papel A4 90g/m² - 500 metros',
                'category' => 'bobines',
                'base_price' => 12.50,
                'unit' => 'bobina',
                'stock_quantity' => 75,
                'min_stock_level' => 10,
                'active' => true,
            ],
            [
                'sku' => 'BOB-A3-80G',
                'name' => 'Bobina A3 80g 250m',
                'description' => 'Bobina papel A3 80g/m² - 250 metros',
                'category' => 'bobines',
                'base_price' => 15.75,
                'unit' => 'bobina',
                'stock_quantity' => 50,
                'min_stock_level' => 8,
                'active' => true,
            ],

            // Envelopes
            [
                'sku' => 'ENV-DL-A4',
                'name' => 'Envelopes DL A4',
                'description' => 'Caixa com 500 envelopes DL A4 - branco',
                'category' => 'envelopes',
                'base_price' => 8.25,
                'unit' => 'cx',
                'stock_quantity' => 300,
                'min_stock_level' => 50,
                'active' => true,
            ],
            [
                'sku' => 'ENV-C5-A4',
                'name' => 'Envelopes C5 A4',
                'description' => 'Caixa com 250 envelopes C5 A4 - branco',
                'category' => 'envelopes',
                'base_price' => 9.50,
                'unit' => 'cx',
                'stock_quantity' => 200,
                'min_stock_level' => 40,
                'active' => true,
            ],

            // Other paper products
            [
                'sku' => 'FOL-COLOR-A4',
                'name' => 'Papel Colorido A4',
                'description' => 'Papel A4 colorido 80g - cores variadas',
                'category' => 'outros',
                'base_price' => 6.95,
                'unit' => 'resma',
                'stock_quantity' => 80,
                'min_stock_level' => 15,
                'active' => true,
            ],
            [
                'sku' => 'FOT-A4-BRILHANTE',
                'name' => 'Papel Fotográfico A4 Brilhante',
                'description' => 'Papel A4 fotográfico brilhante 180g - 100 folhas',
                'category' => 'outros',
                'base_price' => 14.99,
                'unit' => 'pacote',
                'stock_quantity' => 60,
                'min_stock_level' => 12,
                'active' => true,
            ],
        ];

        // Create products and assign pricing
        foreach ($products as $productData) {
            $product = Product::firstOrCreate(
                ['sku' => $productData['sku']],
                $productData
            );

            // Create pricing for each price list
            $this->createProductPricing($product, $standardPriceList, $goldPriceList, $platinumPriceList);
        }

        $this->command->info('Products and pricing created successfully.');
        $this->command->info('Total products: ' . count($products));
    }

    /**
     * Create product pricing for all price lists.
     *
     * @param Product $product
     * @param PriceList $standardPriceList
     * @param PriceList $goldPriceList
     * @param PriceList $platinumPriceList
     * @return void
     */
    protected function createProductPricing(
        Product $product,
        PriceList $standardPriceList,
        PriceList $goldPriceList,
        PriceList $platinumPriceList
    ): void {
        $basePrice = $product->base_price;

        // Calculate discounted prices
        $standardPrice = $basePrice * 1.00; // No discount for standard
        $goldPrice = $basePrice * 0.90; // 10% discount for gold
        $platinumPrice = $basePrice * 0.80; // 20% discount for platinum

        // Create price list items
        PriceListItem::firstOrCreate(
            [
                'price_list_id' => $standardPriceList->id,
                'product_id' => $product->id,
            ],
            [
                'price' => round($standardPrice, 2),
                'min_quantity' => 1,
            ]
        );

        PriceListItem::firstOrCreate(
            [
                'price_list_id' => $goldPriceList->id,
                'product_id' => $product->id,
            ],
            [
                'price' => round($goldPrice, 2),
                'min_quantity' => 1,
            ]
        );

        PriceListItem::firstOrCreate(
            [
                'price_list_id' => $platinumPriceList->id,
                'product_id' => $product->id,
            ],
            [
                'price' => round($platinumPrice, 2),
                'min_quantity' => 1,
            ]
        );
    }
}
