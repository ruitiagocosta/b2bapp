<?php

namespace App\Modules\AuthModule\Repositories;

use App\Interfaces\RepositoryInterface;
use App\Modules\AuthModule\Models\User;
use App\Modules\AuthModule\Repositories\Contracts\UserRepositoryInterface;
use App\Modules\Shared\Repositories\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * User Repository Implementation
 *
 * Handles user data access with caching support.
 */
class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    /**
     * Create a new repository instance.
     *
     * @param User $model
     */
    public function __construct(User $model)
    {
        parent::__construct($model);
        $this->setCachePrefix('user');
    }

    /**
     * Find user by email.
     *
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User
    {
        // Temporarily disable caching to fix autoloading issue
        return $this->model->where('email', $email)->first();

        /* Caching disabled due to __PHP_Incomplete_Class issue
        $cacheKey = "user:email:{$email}";

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, $this->cacheTTL, function() use ($email) {
            return $this->model->where('email', $email)->first();
        });
        */
    }

    /**
     * Find user with customer relationships.
     *
     * @param int $id
     * @return User|null
     */
    public function findWithCustomer(int $id): ?User
    {
        // Temporarily disable caching
        return $this->model->with('customer')->find($id);
    }

    /**
     * Get active users by role.
     *
     * @param string $role
     * @return Collection
     */
    public function getActiveByRole(string $role): Collection
    {
        // Temporarily disable caching
        return $this->model->active()->where('role', $role)->get();
    }

    /**
     * Create new user with hashed password.
     *
     * @param array $data
     * @return User
     */
    public function createWithPassword(array $data): User
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user = $this->model->create($data);

        // Invalidate cache
        $this->invalidateCache($user->id);

        return $user;
    }

    /**
     * Update user password.
     *
     * @param int $id
     * @param string $password
     * @return bool
     */
    public function updatePassword(int $id, string $password): bool
    {
        $user = $this->model->findOrFail($id);
        $result = $user->update([
            'password' => Hash::make($password)
        ]);

        // Invalidate cache
        $this->invalidateCache($id);

        return $result;
    }

    /**
     * Deactivate user.
     *
     * @param int $id
     * @return bool
     */
    public function deactivate(int $id): bool
    {
        $user = $this->model->findOrFail($id);
        $result = $user->update(['active' => false]);

        // Invalidate cache
        $this->invalidateCache($id);

        return $result;
    }

    /**
     * Activate user.
     *
     * @param int $id
     * @return bool
     */
    public function activate(int $id): bool
    {
        $user = $this->model->findOrFail($id);
        $result = $user->update(['active' => true]);

        // Invalidate cache
        $this->invalidateCache($id);

        return $result;
    }

    /**
     * Invalidate cache for specific user.
     *
     * @param int|null $id
     * @return void
     */
    protected function invalidateCache(?int $id = null): void
    {
        parent::invalidateCache($id);

        if ($id) {
            $user = $this->model->find($id);
            if ($user && $user->email) {
                // Invalidate email-based cache
                \Illuminate\Support\Facades\Cache::forget("user:email:{$user->email}");
            }
        }
    }
}
