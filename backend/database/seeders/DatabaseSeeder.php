<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Call seeders in dependency order
        $this->call([
            PriceListSeeder::class,
            AdminUserSeeder::class,
            CustomerSeeder::class,
            ProductSeeder::class,
        ]);

        // Create sample orders with various statuses
        $this->call(OrderSeeder::class);

        $this->command->info('Database seeding completed successfully!');
        $this->command->info('');
        $this->command->info('🔐 Admin Credentials:');
        $this->command->info('   Email: admin@b2bapp.com');
        $this->command->info('   Password: admin123');
        $this->command->info('');
        $this->command->info('👤 Customer Credentials:');
        $this->command->info('   Email: john.doe@acme.com');
        $this->command->info('   Password: customer123');
    }
}
