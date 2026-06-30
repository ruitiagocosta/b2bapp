<?php

namespace App\Interfaces;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Base Repository Interface
 *
 * Defines standard CRUD operations that all repositories must implement.
 * Provides consistent data access interface across the application.
 */
interface RepositoryInterface
{
    /**
     * Find a record by ID.
     *
     * @param int $id
     * @param array $columns
     * @return Model|null
     */
    public function find(int $id, array $columns = ['*']): ?Model;

    /**
     * Find a record by ID with relationships.
     *
     * @param int $id
     * @param array $relations
     * @param array $columns
     * @return Model|null
     */
    public function findWithRelations(int $id, array $relations = [], array $columns = ['*']): ?Model;

    /**
     * Get all records.
     *
     * @param array $columns
     * @return Collection
     */
    public function all(array $columns = ['*']): Collection;

    /**
     * Get paginated records.
     *
     * @param int $perPage
     * @param array $columns
     * @param string $pageName
     * @param int|null $page
     * @return LengthAwarePaginator
     */
    public function paginate(int $perPage = 15, array $columns = ['*'], string $pageName = 'page', ?int $page = null): LengthAwarePaginator;

    /**
     * Create a new record.
     *
     * @param array $data
     * @return Model
     */
    public function create(array $data): Model;

    /**
     * Update a record by ID.
     *
     * @param int $id
     * @param array $data
     * @return Model
     */
    public function update(int $id, array $data): Model;

    /**
     * Delete a record by ID.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool;

    /**
     * Find records by conditions.
     *
     * @param array $conditions
     * @param array $columns
     * @return Collection
     */
    public function where(array $conditions, array $columns = ['*']): Collection;

    /**
     * Find records by conditions with pagination.
     *
     * @param array $conditions
     * @param int $perPage
     * @param array $columns
     * @return LengthAwarePaginator
     */
    public function wherePaginate(array $conditions, int $perPage = 15, array $columns = ['*']): LengthAwarePaginator;

    /**
     * Order records by field.
     *
     * @param string $column
     * @param string $direction
     * @return $this
     */
    public function orderBy(string $column, string $direction = 'asc'): self;

    /**
     * Get count of records.
     *
     * @param array $conditions
     * @return int
     */
    public function count(array $conditions = []): int;
}