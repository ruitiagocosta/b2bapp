<?php

namespace Database\Seeders;

use App\Modules\AuthModule\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default admin user
        User::firstOrCreate(
            ['email' => 'admin@b2bapp.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'active' => true,
                'customer_id' => null,
            ]
        );

        // Create additional test admin
        User::firstOrCreate(
            ['email' => 'testadmin@b2bapp.com'],
            [
                'name' => 'Test Administrator',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'active' => true,
                'customer_id' => null,
            ]
        );

        $this->command->info('Admin users created successfully.');
        $this->command->info('Default admin credentials:');
        $this->command->info('Email: admin@b2bapp.com');
        $this->command->info('Password: admin123');
    }
}
