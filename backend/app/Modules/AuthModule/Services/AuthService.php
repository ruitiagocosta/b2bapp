<?php

namespace App\Modules\AuthModule\Services;

use App\Modules\AuthModule\Models\User;
use App\Modules\AuthModule\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\NewAccessToken;

/**
 * Authentication Service
 *
 * Handles user authentication and token management.
 */
class AuthService
{
    /**
     * User repository instance.
     *
     * @var UserRepositoryInterface
     */
    protected UserRepositoryInterface $userRepository;

    /**
     * Token expiration time in minutes.
     *
     * @var int
     */
    protected int $tokenExpiration = 60;

    /**
     * Create a new auth service instance.
     *
     * @param UserRepositoryInterface $userRepository
     */
    public function __construct(UserRepositoryInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * Authenticate user and generate token.
     *
     * @param array $credentials
     * @return array
     * @throws AuthenticationException
     */
    public function login(array $credentials): array
    {
        $user = $this->userRepository->findByEmail($credentials['email']);

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException('The provided credentials are incorrect.');
        }

        if (!$user->isActive()) {
            throw new AuthenticationException('User account is inactive.');
        }

        // Delete existing tokens
        $user->tokens()->delete();

        // Create new token
        $token = $this->createToken($user);

        return [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_in' => $this->tokenExpiration * 60,
            'user' => $this->getUserData($user),
        ];
    }

    /**
     * Logout user and revoke token.
     *
     * @param User $user
     * @param string $token
     * @return bool
     */
    public function logout(User $user, string $token): bool
    {
        // Sanctum plain text tokens are formatted as "{id}|{raw_token}"
        $parts = explode('|', $token, 2);
        $rawToken = count($parts) === 2 ? $parts[1] : $token;

        $tokenModel = $user->tokens()->where('token', hash('sha256', $rawToken))->first();

        if ($tokenModel) {
            $tokenModel->delete();
            return true;
        }

        return false;
    }

    /**
     * Get authenticated user data.
     *
     * @param User $user
     * @return array
     */
    public function getAuthenticatedUser(User $user): array
    {
        return $this->getUserData($user);
    }

    /**
     * Create API token for user.
     *
     * @param User $user
     * @param string|null $name
     * @return NewAccessToken
     */
    protected function createToken(User $user, ?string $name = null): NewAccessToken
    {
        $tokenName = $name ?? 'api_token_' . now()->format('Y-m-d');

        return $user->createToken($tokenName, ['*'], now()->addMinutes($this->tokenExpiration));
    }

    /**
     * Get user data for response.
     *
     * @param User $user
     * @return array
     */
    protected function getUserData(User $user): array
    {
        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'active' => $user->isActive(),
            'permissions' => $user->getPermissions(),
        ];

        // Include customer data for customer users
        if ($user->isCustomer() && $user->customer) {
            $userData['customer'] = [
                'id' => $user->customer->id,
                'company_name' => $user->customer->company_name,
                'tax_id' => $user->customer->tax_id,
                'credit_limit' => $user->customer->credit_limit,
                'payment_terms' => $user->customer->payment_terms,
                'price_list' => [
                    'id' => $user->customer->price_list_id,
                    'name' => $this->getPriceListName($user->customer->price_list_id),
                ],
            ];
        }

        return $userData;
    }

    /**
     * Get price list name by ID.
     *
     * @param int $priceListId
     * @return string
     */
    protected function getPriceListName(int $priceListId): string
    {
        // This would typically come from PriceList repository
        // For now, return a default
        $priceLists = [
            1 => 'STANDARD',
            2 => 'GOLD',
            3 => 'PLATINUM',
        ];

        return $priceLists[$priceListId] ?? 'UNKNOWN';
    }

    /**
     * Set token expiration time.
     *
     * @param int $minutes
     * @return $this
     */
    public function setTokenExpiration(int $minutes): self
    {
        $this->tokenExpiration = $minutes;
        return $this;
    }
}