<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Comment;
use App\Repositories\Contracts\CommentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class CommentRepository implements CommentRepositoryInterface
{
    public function __construct(
        private readonly Comment $model
    ) {}

    public function all(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->with(['author', 'task'])
            ->latest()
            ->paginate($perPage);
    }

    public function allForTask(int $taskId, int $perPage = 20): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->where('task_id', $taskId)
            ->with('author')
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Model
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return $this->model->newQuery()
            ->create($data)
            ->fresh('author');
    }

    public function update(int $id, array $data): Model
    {
        $comment = $this->findById($id);
        $comment->update($data);

        return $comment->fresh('author');
    }

    public function delete(int $id): bool
    {
        $comment = $this->findById($id);

        return (bool) $comment->delete();
    }
}

