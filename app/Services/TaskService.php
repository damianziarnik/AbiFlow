<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\TaskRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * TaskService – handles business logic and caching for tasks.
 * Delegates data persistence to the repository (Single Responsibility).
 */
class TaskService
{
    private const CACHE_TTL    = 180; // 3 minutes (tasks change more often)
    private const CACHE_PREFIX = 'tasks';

    public function __construct(
        private readonly TaskRepositoryInterface $repository
    ) {}

    /** Get all tasks for a project with filters */
    public function getAllForProject(int $projectId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildCacheKey("project.{$projectId}", $filters, $perPage);

        return Cache::remember($cacheKey, self::CACHE_TTL, fn() =>
            $this->repository->allForProject($projectId, $filters, $perPage)
        );
    }

    /** Get all tasks assigned to a user */
    public function getAllAssignedTo(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildCacheKey("assigned.{$userId}", $filters, $perPage);

        return Cache::remember($cacheKey, self::CACHE_TTL, fn() =>
            $this->repository->allAssignedTo($userId, $filters, $perPage)
        );
    }

    /** Get task details with all relations – no cache (enum casts prevent safe serialization) */
    public function getById(int $id): Model
    {
        return $this->repository->findWithRelations($id);
    }

    /** Get task status counts for a project widget */
    public function getStatusWidget(int $projectId): array
    {
        $cacheKey = $this->buildCacheKey("widget.status.{$projectId}");

        return Cache::remember($cacheKey, self::CACHE_TTL, fn() =>
            $this->repository->countByStatus($projectId)
        );
    }

    /** Create a new task and flush relevant caches */
    public function create(array $data): Model
    {
        $task = $this->repository->create($data);
        $this->flushProjectCache($data['project_id']);

        return $task;
    }

    /** Update a task and flush relevant caches */
    public function update(int $id, array $data): Model
    {
        $existing = $this->repository->findById($id);
        $task     = $this->repository->update($id, $data);

        $this->flushTaskCache($id);
        $this->flushProjectCache($existing->project_id);

        return $task;
    }

    /** Delete a task and flush relevant caches */
    public function delete(int $id): bool
    {
        $task   = $this->repository->findById($id);
        $result = $this->repository->delete($id);

        $this->flushTaskCache($id);
        $this->flushProjectCache($task->project_id);

        return $result;
    }

    /** Build a unique cache key */
    private function buildCacheKey(string $suffix, array $filters = [], int $perPage = 0): string
    {
        $hash = md5(serialize($filters) . $perPage);

        return self::CACHE_PREFIX . ".{$suffix}.{$hash}";
    }

    /** Flush all cache entries related to a project's tasks */
    private function flushProjectCache(int $projectId): void
    {
        Cache::forget(self::CACHE_PREFIX . ".project.{$projectId}.*");
        Cache::forget(self::CACHE_PREFIX . ".widget.status.{$projectId}.*");
    }

    /** Flush task detail cache */
    private function flushTaskCache(int $id): void
    {
        Cache::forget(self::CACHE_PREFIX . ".detail.{$id}.*");
    }
}

