<?php

namespace Database\Seeders;

use App\Modules\AuthModule\Models\User;
use App\Modules\CustomerModule\Models\Customer;
use App\Modules\CatalogModule\Models\PriceList;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerSeeder extends Seeder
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

        // Create sample customers
        $customers = [
            [
                'company_name' => 'Acme Corporation',
                'tax_id' => '123456789',
                'email' => 'contact@acme.com',
                'phone' => '+351 123 456 789',
                'address' => 'Business Park, Building A',
                'city' => 'Lisbon',
                'postal_code' => '1000-001',
                'country' => 'Portugal',
                'price_list_id' => $goldPriceList->id,
                'credit_limit' => 10000.00,
                'payment_terms' => 30,
                'users' => [
                    [
                        'name' => 'John Doe',
                        'email' => 'john.doe@acme.com',
                        'password' => 'customer123',
                    ],
                ],
            ],
            [
                'company_name' => 'Tech Solutions Ltd',
                'tax_id' => '987654321',
                'email' => 'info@techsolutions.com',
                'phone' => '+351 987 654 321',
                'address' => 'Technology Park, Suite 100',
                'city' => 'Porto',
                'postal_code' => '4000-001',
                'country' => 'Portugal',
                'price_list_id' => $platinumPriceList->id,
                'credit_limit' => 25000.00,
                'payment_terms' => 45,
                'users' => [
                    [
                        'name' => 'Jane Smith',
                        'email' => 'jane.smith@techsolutions.com',
                        'password' => 'customer123',
                    ],
                    [
                        'name' => 'Bob Johnson',
                        'email' => 'bob.johnson@techsolutions.com',
                        'password' => 'customer123',
                    ],
                ],
            ],
            [
                'company_name' => 'Paper Supplies Inc',
                'tax_id' => '456789123',
                'email' => 'sales@papersupplies.com',
                'phone' => '+351 555 123 456',
                'address' => 'Industrial Zone, Warehouse 5',
                'city' => 'Faro',
                'postal_code' => '8000-001',
                'country' => 'Portugal',
                'price_list_id' => $standardPriceList->id,
                'credit_limit' => 5000.00,
                'payment_terms' => 30,
                'users' => [
                    [
                        'name' => 'Carlos Silva',
                        'email' => 'carlos.silva@papersupplies.com',
                        'password' => 'customer123',
                    ],
                ],
            ],
        ];

        foreach ($customers as $customerData) {
            // Extract users data
            $usersData = $customerData['users'] ?? [];
            unset($customerData['users']);

            // Create customer
            $customer = Customer::firstOrCreate(
                ['tax_id' => $customerData['tax_id']],
                $customerData
            );

            // Create users for the customer
            foreach ($usersData as $userData) {
                User::firstOrCreate(
                    ['email' => $userData['email']],
                    [
                        'name' => $userData['name'],
                        'password' => Hash::make($userData['password']),
                        'role' => 'customer',
                        'active' => true,
                        'customer_id' => $customer->id,
                    ]
                );
            }
        }

        $this->command->info('Customers and users created successfully.');
        $this->command->info('Sample customer credentials:');
        $this->command->info('Email: john.doe@acme.com | Password: customer123');
        $this->command->info('Email: jane.smith@techsolutions.com | Password: customer123');
        $this->command->info('Email: carlos.silva@papersupplies.com | Password: customer123');
    }
}
