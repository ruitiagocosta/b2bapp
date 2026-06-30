<?php

namespace Database\Seeders;

use App\Modules\AuthModule\Models\User;
use App\Modules\CustomerModule\Models\Customer;
use App\Modules\CatalogModule\Models\PriceList;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin user (no customer account)
        User::firstOrCreate(
            ['email' => 'admin@b2b.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'active' => true,
            ]
        );

        // Customer user linked to a customer account
        $standardPriceList = PriceList::where('code', 'STANDARD')->first();

        $customer = Customer::firstOrCreate(
            ['tax_id' => 'TEST-000001'],
            [
                'company_name' => 'Test Company',
                'email' => 'company@test.com',
                'phone' => '+351 000 000 000',
                'address' => 'Test Street, 1',
                'city' => 'Lisbon',
                'postal_code' => '1000-000',
                'country' => 'Portugal',
                'price_list_id' => $standardPriceList?->id,
                'credit_limit' => 5000.00,
                'payment_terms' => 30,
                'active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'customer@test.com'],
            [
                'name' => 'Test Customer',
                'password' => Hash::make('customer123'),
                'role' => 'customer',
                'active' => true,
                'customer_id' => $customer->id,
            ]
        );

        $this->command->info('Test users created successfully!');
        $this->command->info('Admin: admin@b2b.com / admin123');
        $this->command->info('Customer: customer@test.com / customer123 (linked to Test Company)');
    }
}
