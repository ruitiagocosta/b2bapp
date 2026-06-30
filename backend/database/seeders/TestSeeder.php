<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\CustomerModule\Models\Customer;
use App\Modules\AuthModule\Models\User;
use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Models\PriceList;

class TestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a standard price list
        $priceList = PriceList::create([
            'name' => 'Standard Price List',
            'code' => 'STANDARD',
            'type' => 'standard',
            'active' => true,
        ]);

        // Create a test customer
        $customer = Customer::create([
            'company_name' => 'Test Customer B2B',
            'tax_id' => 'TAX123456',
            'email' => 'customer@example.com',
            'phone' => '1234567890',
            'address' => 'Test Address',
            'city' => 'Lisbon',
            'postal_code' => '1000-001',
            'country' => 'Portugal',
            'price_list_id' => $priceList->id,
            'credit_limit' => 5000.00,
            'payment_terms' => 30, // integer for days
            'active' => true,
        ]);

        // Create admin user (use firstOrCreate to avoid duplicates with CustomerSeeder)
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'active' => true,
            ]
        );

        // Create customer user (use firstOrCreate to avoid duplicates with CustomerSeeder)
        User::firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Customer User',
                'password' => bcrypt('password'),
                'role' => 'customer',
                'active' => true,
                'customer_id' => $customer->id,
            ]
        );

        // Create some test products
        Product::create([
            'sku' => 'PAPEL-A4-001',
            'name' => 'Papel A4 Premium 80g',
            'description' => 'Papel A4 premium qualidade 80g/m2',
            'category' => 'papel_a4',
            'base_price' => 5.99,
            'unit' => 'maço',
            'stock_quantity' => 1000,
            'min_stock_level' => 100,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'BOBINA-001',
            'name' => 'Bobina Térmica 80mm',
            'description' => 'Bobina papel térmico 80mm x 70m',
            'category' => 'bobines',
            'base_price' => 2.50,
            'unit' => 'unidade',
            'stock_quantity' => 500,
            'min_stock_level' => 50,
            'active' => true,
        ]);

        Product::create([
            'sku' => 'ENV-DL-001',
            'name' => 'Envelope DL Branco',
            'description' => 'Envelope DL branco com janela',
            'category' => 'envelopes',
            'base_price' => 0.15,
            'unit' => 'unidade',
            'stock_quantity' => 2000,
            'min_stock_level' => 200,
            'active' => true,
        ]);
    }
}