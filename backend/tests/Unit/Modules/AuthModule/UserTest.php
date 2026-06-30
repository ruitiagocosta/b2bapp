<?php

namespace Tests\Unit\Modules\AuthModule;

use App\Modules\AuthModule\Models\User;
use App\Modules\CatalogModule\Models\PriceList;
use App\Modules\CustomerModule\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Hash;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_correct_fillable_attributes()
    {
        $user = new User();

        $expectedFillable = [
            'customer_id',
            'name',
            'email',
            'password',
            'role',
            'active',
        ];

        $this->assertEquals($expectedFillable, $user->getFillable());
    }

    public function test_user_has_correct_hidden_attributes()
    {
        $user = new User();

        $expectedHidden = [
            'password',
            'remember_token',
        ];

        $this->assertEquals($expectedHidden, $user->getHidden());
    }

    public function test_user_has_correct_casts()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => 1,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->refresh();

        $this->assertInstanceOf(\DateTime::class, $user->email_verified_at);
        $this->assertIsBool($user->active);
        $this->assertIsInt($user->customer_id ?? 0);
    }

    public function test_user_belongs_to_customer()
    {
        $priceList = PriceList::create(['name' => 'Standard', 'code' => 'STANDARD', 'type' => 'standard']);
        $customer = Customer::create([
            'company_name' => 'Test Customer',
            'email' => 'company@example.com',
            'phone' => '1234567890',
            'tax_id' => 'TAX123',
            'price_list_id' => $priceList->id,
            'active' => true,
        ]);

        $user = User::create([
            'customer_id' => $customer->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $this->assertInstanceOf(Customer::class, $user->customer);
        $this->assertEquals($customer->id, $user->customer->id);
    }

    public function test_is_admin_returns_true_for_admin_role()
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->assertTrue($user->isAdmin());
    }

    public function test_is_admin_returns_false_for_non_admin_role()
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $this->assertFalse($user->isAdmin());
    }

    public function test_is_customer_returns_true_for_customer_role()
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $this->assertTrue($user->isCustomer());
    }

    public function test_is_customer_returns_false_for_non_customer_role()
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->assertFalse($user->isCustomer());
    }

    public function test_is_active_returns_true_for_active_users()
    {
        $user = User::create([
            'name' => 'Active User',
            'email' => 'active@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->assertTrue($user->isActive());
    }

    public function test_is_active_returns_false_for_inactive_users()
    {
        $user = User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => false,
        ]);

        $this->assertFalse($user->isActive());
    }

    public function test_active_scope_filters_active_users()
    {
        User::create([
            'name' => 'Active User 1',
            'email' => 'active1@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => false,
        ]);

        User::create([
            'name' => 'Active User 2',
            'email' => 'active2@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $activeUsers = User::active()->get();

        $this->assertCount(2, $activeUsers);
        $this->assertTrue($activeUsers->every(fn($u) => $u->isActive()));
    }

    public function test_admins_scope_filters_admin_users()
    {
        User::create([
            'name' => 'Admin User 1',
            'email' => 'admin1@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        User::create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        User::create([
            'name' => 'Admin User 2',
            'email' => 'admin2@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $adminUsers = User::admins()->get();

        $this->assertCount(2, $adminUsers);
        $this->assertTrue($adminUsers->every(fn($u) => $u->isAdmin()));
    }

    public function test_customers_scope_filters_customer_users()
    {
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        User::create([
            'name' => 'Customer User 1',
            'email' => 'customer1@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        User::create([
            'name' => 'Customer User 2',
            'email' => 'customer2@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $customerUsers = User::customers()->get();

        $this->assertCount(2, $customerUsers);
        $this->assertTrue($customerUsers->every(fn($u) => $u->isCustomer()));
    }

    public function test_get_permissions_returns_admin_permissions()
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $permissions = $user->getPermissions();

        $expectedPermissions = [
            'products.create',
            'products.update',
            'products.delete',
            'customers.view',
            'customers.create',
            'customers.update',
            'orders.view_all',
            'orders.update_status',
        ];

        $this->assertEquals($expectedPermissions, $permissions);
    }

    public function test_get_permissions_returns_customer_permissions()
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $permissions = $user->getPermissions();

        $expectedPermissions = [
            'products.view',
            'orders.create',
            'orders.view_own',
        ];

        $this->assertEquals($expectedPermissions, $permissions);
    }

    public function test_get_permissions_returns_empty_array_for_unknown_role()
    {
        $user = new User(['role' => 'unknown']);

        $permissions = $user->getPermissions();

        $this->assertEmpty($permissions);
    }

    public function test_has_permission_returns_true_for_valid_permission()
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->assertTrue($user->hasPermission('products.create'));
        $this->assertTrue($user->hasPermission('orders.update_status'));
    }

    public function test_has_permission_returns_false_for_invalid_permission()
    {
        $user = User::create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $this->assertFalse($user->hasPermission('products.delete'));
        $this->assertFalse($user->hasPermission('admin.unknown'));
    }

    public function test_password_is_hashed_automatically()
    {
        $plainPassword = 'my-secret-password';

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => $plainPassword,
            'role' => 'admin',
            'active' => true,
        ]);

        $this->assertNotEquals($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
    }
}
