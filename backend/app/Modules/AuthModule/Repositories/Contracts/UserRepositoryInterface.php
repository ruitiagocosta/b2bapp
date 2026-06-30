<?php

namespace App\Modules\AuthModule\Repositories\Contracts;

use App\Interfaces\RepositoryInterface;
use App\Modules\AuthModule\Models\User;

/**
 * User Repository Interface
 *
 * Defines user-specific data access operations.
 */
interface UserRepositoryInterface extends RepositoryInterface
{
    /**
     * Find user by email.
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User;

    /**
     * Find user with customer relationships.
     *
     * @param int $id
     * @return User|null
     */
    public function findWithCustomer(int $id): ?User;

    /**
     * Get active users by role.
     *
     * @param string $role
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActiveByRole(string $role): \Illuminate\Database\Eloquent\Collection;

    /**
     * Create new user with hashed password.
     *
     * @param array $data
     * @return User
     */
    public function createWithPassword(array $data): User;

    /**
     * Update user password.
     *
     * @param int $id
     * @param string $password
     * @return bool
     */
    public function updatePassword(int $id, string $password): bool;

    /**
     * Deactivate user.
     *
     * @param int $id
     * @return bool
     */
    public function deactivate(int $id): bool;

    /**
     * Activate user.
     *
     * @param int $id
     * @return bool
     */
    public function activate(int $id): bool;
}