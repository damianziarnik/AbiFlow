<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\CommentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * CommentService – handles business logic and caching for comments.
 * Delegates data persistence to the repository (Single Responsibility).
 */
class CommentService
{
    private const CACHE_TTL    = 120; // 2 minutes
    private const CACHE_PREFIX = 'comments';

    public function __construct(
        private readonly CommentRepositoryInterface $repository
    ) {}

    /** Get paginated comments for a task */
    public function getAllForTask(int $taskId, int $perPage = 20): LengthAwarePaginator
    {
        $cacheKey = self::CACHE_PREFIX . ".task.{$taskId}.page." . request('page', 1);

        return Cache::remember($cacheKey, self::CACHE_TTL, fn() =>
            $this->repository->allForTask($taskId, $perPage)
        );
    }

    /** Get a single comment – no cache needed for single record lookup */
    public function getById(int $id): Model
    {
        return $this->repository->findById($id);
    }

    /** Create a comment and flush task cache */
    public function create(array $data): Model
    {
        $comment = $this->repository->create($data);
        $this->flushTaskCache($data['task_id']);

        return $comment;
    }

    /** Update a comment and flush task cache */
    public function update(int $id, array $data): Model
    {
        $existing = $this->repository->findById($id);
        $comment  = $this->repository->update($id, $data);

        $this->flushTaskCache($existing->task_id);

        return $comment;
    }

    /** Delete a comment and flush task cache */
    public function delete(int $id): bool
    {
        $comment = $this->repository->findById($id);
        $result  = $this->repository->delete($id);

        $this->flushTaskCache($comment->task_id);

        return $result;
    }

    /** Flush all cached comment pages for a task */
    private function flushTaskCache(int $taskId): void
    {
        // Remove cached pages for the task
        for ($page = 1; $page <= 10; $page++) {
            Cache::forget(self::CACHE_PREFIX . ".task.{$taskId}.page.{$page}");
        }
    }
}

