<?php

namespace App\Modules\Shared\Repositories;

use App\Interfaces\RepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/**
 * Base Repository Abstract Class
 *
 * Provides standard CRUD operations with Redis caching support.
 * All concrete repositories should extend this class.
 */
abstract class BaseRepository implements RepositoryInterface
{
    /**
     * The model instance.
     *
     * @var Model
     */
    protected Model $model;

    /**
     * Query builder instance.
     *
     * @var Builder|null
     */
    protected ?Builder $query = null;

    /**
     * Cache key prefix.
     *
     * @var string
     */
    protected string $cachePrefix = '';

    /**
     * Cache TTL in seconds (default: 1 hour).
     *
     * @var int
     */
    protected int $cacheTTL = 3600;

    /**
     * Create a new repository instance.
     *
     * @param Model $model
     */
    public function __construct(Model $model)
    {
        $this->model = $model;
        $this->resetQuery();
    }

    /**
     * Get the model instance.
     *
     * @return Model
     */
    public function getModel(): Model
    {
        return $this->model;
    }

    /**
     * Reset query builder.
     *
     * @return $this
     */
    protected function resetQuery(): self
    {
        $this->query = $this->model->newQuery();
        return $this;
    }

    /**
     * Find a record by ID with optional caching.
     *
     * @param int $id
     * @param array $columns
     * @return Model|null
     */
    public function find(int $id, array $columns = ['*']): ?Model
    {
        $cacheKey = "{$this->cachePrefix}:{$id}";

        // Cache raw attributes (a plain array) to avoid __PHP_Incomplete_Class
        // on deserialization when Eloquent model objects are stored in Redis.
        $cached = Cache::remember($cacheKey, $this->cacheTTL, function() use ($id, $columns) {
            $model = $this->model->select($columns)->find($id);
            return ['found' => $model !== null, 'attributes' => $model?->getAttributes() ?? []];
        });

        if (!$cached['found']) {
            return null;
        }

        $instance = $this->model->newInstance();
        $instance->setRawAttributes($cached['attributes'], true);
        $instance->exists = true;
        return $instance;
    }

    /**
     * Find a record by ID with relationships.
     *
     * @param int $id
     * @param array $relations
     * @param array $columns
     * @return Model|null
     */
    public function findWithRelations(int $id, array $relations = [], array $columns = ['*']): ?Model
    {
        // Relations contain nested Model/Collection instances which cannot be
        // safely round-tripped through PHP serialization in the cache, so we
        // always query fresh here.
        return $this->model->with($relations)->select($columns)->find($id);
    }

    /**
     * Get all records.
     *
     * @param array $columns
     * @return Collection
     */
    public function all(array $columns = ['*']): Collection
    {
        return $this->model->select($columns)->get();
    }

    /**
     * Get paginated records.
     *
     * @param int $perPage
     * @param array $columns
     * @param string $pageName
     * @param int|null $page
     * @return LengthAwarePaginator
     */
    public function paginate(int $perPage = 15, array $columns = ['*'], string $pageName = 'page', ?int $page = null): LengthAwarePaginator
    {
        return $this->model->select($columns)->paginate($perPage, $columns, $pageName, $page);
    }

    /**
     * Create a new record.
     *
     * @param array $data
     * @return Model
     */
    public function create(array $data): Model
    {
        $model = $this->model->create($data);

        // Invalidate cache after creation
        $this->invalidateCache($model->id);

        return $model;
    }

    /**
     * Update a record by ID.
     *
     * @param int $id
     * @param array $data
     * @return Model
     */
    public function update(int $id, array $data): Model
    {
        $model = $this->model->findOrFail($id);
        $model->update($data);

        // Invalidate cache after update
        $this->invalidateCache($id);

        return $model->fresh();
    }

    /**
     * Delete a record by ID.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $model = $this->model->findOrFail($id);
        $result = $model->delete();

        // Invalidate cache after deletion
        $this->invalidateCache($id);

        return $result;
    }

    /**
     * Find records by conditions.
     *
     * @param array $conditions
     * @param array $columns
     * @return Collection
     */
    public function where(array $conditions, array $columns = ['*']): Collection
    {
        $this->resetQuery();

        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                $this->query->whereIn($field, $value);
            } else {
                $this->query->where($field, $value);
            }
        }

        return $this->query->select($columns)->get();
    }

    /**
     * Find records by conditions with pagination.
     *
     * @param array $conditions
     * @param int $perPage
     * @param array $columns
     * @return LengthAwarePaginator
     */
    public function wherePaginate(array $conditions, int $perPage = 15, array $columns = ['*']): LengthAwarePaginator
    {
        $this->resetQuery();

        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                $this->query->whereIn($field, $value);
            } else {
                $this->query->where($field, $value);
            }
        }

        return $this->query->select($columns)->paginate($perPage, $columns);
    }

    /**
     * Order records by field.
     *
     * @param string $column
     * @param string $direction
     * @return $this
     */
    public function orderBy(string $column, string $direction = 'asc'): self
    {
        if ($this->query) {
            $this->query->orderBy($column, $direction);
        }
        return $this;
    }

    /**
     * Get count of records.
     *
     * @param array $conditions
     * @return int
     */
    public function count(array $conditions = []): int
    {
        $this->resetQuery();

        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                $this->query->whereIn($field, $value);
            } else {
                $this->query->where($field, $value);
            }
        }

        return $this->query->count();
    }

    /**
     * Invalidate cache for a specific record.
     *
     * @param int|null $id
     * @return void
     */
    protected function invalidateCache(?int $id = null): void
    {
        if ($id) {
            // Invalidate specific record cache
            Cache::forget("{$this->cachePrefix}:{$id}");

            // Invalidate all pattern matching caches
            $pattern = "{$this->cachePrefix}:{$id}*";
            $this->invalidateCachePattern($pattern);
        }

        // Invalidate list caches
        $pattern = "{$this->cachePrefix}:list*";
        $this->invalidateCachePattern($pattern);
    }

    /**
     * Invalidate cache by pattern.
     *
     * @param string $pattern
     * @return void
     */
    protected function invalidateCachePattern(string $pattern): void
    {
        if (Cache::getStore() instanceof \Illuminate\Cache\RedisStore) {
            $redis = Redis::connection();
            $keys = $redis->keys("{$pattern}");

            if (!empty($keys)) {
                $redis->del($keys);
            }
        }
    }

    /**
     * Set cache TTL.
     *
     * @param int $seconds
     * @return $this
     */
    public function setCacheTTL(int $seconds): self
    {
        $this->cacheTTL = $seconds;
        return $this;
    }

    /**
     * Set cache prefix.
     *
     * @param string $prefix
     * @return $this
     */
    public function setCachePrefix(string $prefix): self
    {
        $this->cachePrefix = $prefix;
        return $this;
    }
}