<?php

namespace Tests\Feature\Modules\AuthModule;

use App\Modules\AuthModule\Models\User;
use App\Modules\CatalogModule\Models\PriceList;
use App\Modules\CustomerModule\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $priceList = PriceList::create(['name' => 'Standard', 'code' => 'STANDARD', 'type' => 'standard']);
        $customer = Customer::create([
            'company_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '1234567890',
            'tax_id' => 'TAX123',
            'credit_limit' => 5000.00,
            'payment_terms' => 30,
            'price_list_id' => $priceList->id,
            'active' => true,
        ]);

        $this->customerUser = User::create([
            'customer_id' => $customer->id,
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);
    }

    public function test_login_successful_with_valid_credentials()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                        'active',
                        'permissions',
                    ],
                ],
                'meta' => [
                    'timestamp',
                    'request_id',
                ],
            ])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'admin@example.com')
            ->assertJsonPath('data.user.role', 'admin');
    }

    public function test_login_fails_with_invalid_email()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(401)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'message',
                ],
                'meta' => [
                    'timestamp',
                    'request_id',
                ],
            ])
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_login_fails_with_invalid_password()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_login_fails_with_inactive_user()
    {
        User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_login_requires_email_field()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['code', 'message', 'details']]);
    }

    public function test_login_requires_password_field()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['code', 'message', 'details']]);
    }

    public function test_login_requires_valid_email_format()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'invalid-email',
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['error' => ['code', 'message', 'details']]);
    }

    public function test_customer_login_includes_customer_data()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => [
                        'customer' => [
                            'id',
                            'company_name',
                            'tax_id',
                            'credit_limit',
                            'payment_terms',
                            'price_list',
                        ],
                    ],
                ],
            ])
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonPath('data.user.customer.company_name', 'Test Customer');
    }

    public function test_logout_successful_with_valid_token()
    {
        $token = $this->adminUser->createToken('test_token')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJsonPath('data.message', 'Successfully logged out');

        // Verify token is revoked
        $this->assertEquals(0, $this->adminUser->tokens()->count());
    }

    public function test_logout_fails_without_authentication()
    {
        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(401);
    }

    public function test_logout_fails_with_invalid_token()
    {
        $response = $this->withToken('invalid_token')
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(401);
    }

    public function test_get_authenticated_user_with_valid_token()
    {
        $token = $this->adminUser->createToken('test_token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'active',
                    'permissions',
                ],
                'meta' => [
                    'timestamp',
                    'request_id',
                ],
            ])
            ->assertJsonPath('data.email', 'admin@example.com')
            ->assertJsonPath('data.role', 'admin');
    }

    public function test_get_authenticated_user_returns_customer_data_for_customer()
    {
        $token = $this->customerUser->createToken('test_token')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.role', 'customer')
            ->assertJsonPath('data.customer.company_name', 'Test Customer');
    }

    public function test_get_authenticated_user_fails_without_token()
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    public function test_get_authenticated_user_fails_with_invalid_token()
    {
        $response = $this->withToken('invalid_token')
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    public function test_login_returns_correct_permissions_for_admin()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonCount(8, 'data.user.permissions')
            ->assertJsonPath('data.user.permissions.0', 'products.create')
            ->assertJsonPath('data.user.permissions.1', 'products.update');
    }

    public function test_login_returns_correct_permissions_for_customer()
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonCount(3, 'data.user.permissions')
            ->assertJsonPath('data.user.permissions.0', 'products.view')
            ->assertJsonPath('data.user.permissions.1', 'orders.create');
    }

    public function test_logout_multiple_times_with_same_token()
    {
        $token = $this->adminUser->createToken('test_token')->plainTextToken;

        // First logout should succeed
        $firstResponse = $this->withToken($token)
            ->postJson('/api/v1/auth/logout');

        $firstResponse->assertStatus(200);

        // Second logout with same token should fail
        $secondResponse = $this->withToken($token)
            ->postJson('/api/v1/auth/logout');

        $secondResponse->assertStatus(401);
    }

    public function test_login_creates_new_token_on_each_login()
    {
        // First login
        $firstResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $firstToken = $firstResponse->json('data.token');

        // Second login (should create new token and delete old one)
        $secondResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $secondToken = $secondResponse->json('data.token');

        $this->assertNotEquals($firstToken, $secondToken);

        // First token should no longer be valid
        $testOldTokenResponse = $this->withToken($firstToken)
            ->getJson('/api/v1/auth/me');

        $testOldTokenResponse->assertStatus(401);
    }
}