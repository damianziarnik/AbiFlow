<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\ProjectRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * ProjectService – handles business logic and caching for projects.
 * Delegates data persistence to the repository (Single Responsibility).
 */
class ProjectService
{
    private const CACHE_TTL    = 300; // 5 minutes
    private const CACHE_PREFIX = 'projects';

    public function __construct(
        private readonly ProjectRepositoryInterface $repository
    ) {}

    /** Get paginated projects with per-project task statistics */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildCacheKey('list', $filters, $perPage);

        return Cache::remember($cacheKey, self::CACHE_TTL, fn() =>
            $this->repository->allWithStats($filters, $perPage)
        );
    }

    /** Get single project with all relations – no cache (enum casts prevent safe serialization) */
    public function getById(int $id): Model
    {
        return $this->repository->findWithRelations($id);
    }

    /** Create a new project and flush list cache */
    public function create(array $data): Model
    {
        $project = $this->repository->create($data);
        $this->flushListCache();

        return $project;
    }

    /** Update project and flush related cache entries */
    public function update(int $id, array $data): Model
    {
        $project = $this->repository->update($id, $data);
        $this->flushCache($id);

        return $project;
    }

    /** Delete project and flush related cache entries */
    public function delete(int $id): bool
    {
        $result = $this->repository->delete($id);
        $this->flushCache($id);

        return $result;
    }

    /** Build a unique cache key from parameters */
    private function buildCacheKey(string $suffix, array $filters = [], int $perPage = 0): string
    {
        $hash = md5(serialize($filters) . $perPage);

        return self::CACHE_PREFIX . ".{$suffix}.{$hash}";
    }

    /** Flush all list cache entries */
    private function flushListCache(): void
    {
        Cache::forget(self::CACHE_PREFIX . '.list.*');
    }

    /** Flush both detail and list cache for a project */
    private function flushCache(int $id): void
    {
        Cache::forget(self::CACHE_PREFIX . ".detail.{$id}.*");
        $this->flushListCache();
    }
}

