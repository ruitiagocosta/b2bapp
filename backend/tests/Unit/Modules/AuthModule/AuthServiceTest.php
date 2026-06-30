<?php

namespace Tests\Unit\Modules\AuthModule;

use App\Modules\AuthModule\Models\User;
use App\Modules\AuthModule\Repositories\Contracts\UserRepositoryInterface;
use App\Modules\AuthModule\Services\AuthService;
use App\Modules\CatalogModule\Models\PriceList;
use App\Modules\CustomerModule\Models\Customer;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Mockery;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    protected AuthService $authService;
    protected $userRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepositoryMock = Mockery::mock(UserRepositoryInterface::class);
        $this->authService = new AuthService($this->userRepositoryMock);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_login_successful_with_valid_credentials()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->userRepositoryMock
            ->shouldReceive('findByEmail')
            ->with('test@example.com')
            ->andReturn($user);

        $result = $this->authService->login([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('token_type', $result);
        $this->assertArrayHasKey('expires_in', $result);
        $this->assertArrayHasKey('user', $result);
        $this->assertEquals('Bearer', $result['token_type']);
        $this->assertIsArray($result['user']);
        $this->assertEquals('test@example.com', $result['user']['email']);
    }

    public function test_login_fails_with_invalid_email()
    {
        $this->userRepositoryMock
            ->shouldReceive('findByEmail')
            ->with('nonexistent@example.com')
            ->andReturn(null);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('The provided credentials are incorrect.');

        $this->authService->login([
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ]);
    }

    public function test_login_fails_with_invalid_password()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('correct-password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->userRepositoryMock
            ->shouldReceive('findByEmail')
            ->with('test@example.com')
            ->andReturn($user);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('The provided credentials are incorrect.');

        $this->authService->login([
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);
    }

    public function test_login_fails_for_inactive_user()
    {
        $user = User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => false,
        ]);

        $this->userRepositoryMock
            ->shouldReceive('findByEmail')
            ->with('inactive@example.com')
            ->andReturn($user);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('User account is inactive.');

        $this->authService->login([
            'email' => 'inactive@example.com',
            'password' => 'password',
        ]);
    }

    public function test_login_deletes_existing_tokens()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        // Create existing tokens
        $user->createToken('old_token_1');
        $user->createToken('old_token_2');

        $this->assertEquals(2, $user->tokens()->count());

        $this->userRepositoryMock
            ->shouldReceive('findByEmail')
            ->with('test@example.com')
            ->andReturn($user);

        $this->authService->login([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        // Old tokens should be deleted, only new token exists
        $this->assertEquals(1, $user->tokens()->count());
    }

    public function test_logout_successfully_revokes_token()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $token = $user->createToken('test_token');
        $plainTextToken = $token->plainTextToken;

        $result = $this->authService->logout($user, $plainTextToken);

        $this->assertTrue($result);
        $this->assertEquals(0, $user->tokens()->count());
    }

    public function test_logout_returns_false_for_nonexistent_token()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $result = $this->authService->logout($user, 'nonexistent_token');

        $this->assertFalse($result);
    }

    public function test_get_authenticated_user_returns_correct_data()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $result = $this->authService->getAuthenticatedUser($user);

        $this->assertIsArray($result);
        $this->assertEquals($user->id, $result['id']);
        $this->assertEquals('Test User', $result['name']);
        $this->assertEquals('test@example.com', $result['email']);
        $this->assertEquals('admin', $result['role']);
        $this->assertTrue($result['active']);
        $this->assertIsArray($result['permissions']);
    }

    public function test_get_authenticated_user_includes_customer_data()
    {
        $priceList = PriceList::create(['name' => 'Standard', 'code' => 'STANDARD', 'type' => 'standard']);
        $customer = Customer::create([
            'company_name' => 'Test Company',
            'email' => 'company@example.com',
            'phone' => '1234567890',
            'tax_id' => 'TAX123',
            'credit_limit' => 10000.00,
            'payment_terms' => 30,
            'price_list_id' => $priceList->id,
            'active' => true,
        ]);

        $user = User::create([
            'customer_id' => $customer->id,
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'active' => true,
        ]);

        $result = $this->authService->getAuthenticatedUser($user);

        $this->assertArrayHasKey('customer', $result);
        $this->assertEquals($customer->id, $result['customer']['id']);
        $this->assertEquals('Test Company', $result['customer']['company_name']);
        $this->assertEquals('TAX123', $result['customer']['tax_id']);
        $this->assertEquals(10000.00, $result['customer']['credit_limit']);
        $this->assertEquals(30, $result['customer']['payment_terms']);
    }

    public function test_set_token_expiration_modifies_expiration_time()
    {
        $this->authService->setTokenExpiration(120);

        // Create a user and login to check the token expiration
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->userRepositoryMock
            ->shouldReceive('findByEmail')
            ->with('test@example.com')
            ->andReturn($user);

        $result = $this->authService->login([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertEquals(7200, $result['expires_in']); // 120 minutes * 60 seconds
    }

    public function test_login_generates_valid_bearer_token()
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $this->userRepositoryMock
            ->shouldReceive('findByEmail')
            ->with('test@example.com')
            ->andReturn($user);

        $result = $this->authService->login([
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertIsString($result['token']);
        $this->assertNotEmpty($result['token']);
        $this->assertStringContainsString('|', $result['token']); // Sanctum tokens have this format
    }

    public function test_get_authenticated_user_returns_empty_customer_for_admin()
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $result = $this->authService->getAuthenticatedUser($user);

        $this->assertArrayNotHasKey('customer', $result);
    }

    public function test_get_authenticated_user_includes_permissions()
    {
        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $result = $this->authService->getAuthenticatedUser($user);

        $this->assertArrayHasKey('permissions', $result);
        $this->assertIsArray($result['permissions']);
        $this->assertContains('products.create', $result['permissions']);
        $this->assertContains('orders.view_all', $result['permissions']);
    }
}