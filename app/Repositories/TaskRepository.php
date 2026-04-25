<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Task;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TaskRepository implements TaskRepositoryInterface
{
    public function __construct(
        private readonly Task $model
    ) {}

    public function all(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with(['project', 'assignee', 'creator'])
            ->withCount('comments');

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function allForProject(int $projectId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->where('project_id', $projectId)
            ->with(['assignee', 'creator'])
            ->withCount('comments');

        $this->applyFilters($query, $filters);

        return $query->orderByRaw(
            "FIELD(priority, 'urgent', 'high', 'medium', 'low')"
        )->latest()->paginate($perPage);
    }

    public function findById(int $id): Model
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function findWithRelations(int $id): Task
    {
        return $this->model->newQuery()
            ->with(['project', 'assignee', 'creator', 'comments.author'])
            ->withCount('comments')
            ->findOrFail($id);
    }

    public function allAssignedTo(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->where('assigned_to', $userId)
            ->with(['project', 'creator'])
            ->withCount('comments');

        $this->applyFilters($query, $filters);

        return $query->latest()->paginate($perPage);
    }

    public function countByStatus(int $projectId): array
    {
        return $this->model->newQuery()
            ->where('project_id', $projectId)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    public function create(array $data): Model
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(int $id, array $data): Model
    {
        $task = $this->findById($id);
        $task->update($data);

        return $task->fresh(['project', 'assignee', 'creator']);
    }

    public function delete(int $id): bool
    {
        $task = $this->findById($id);

        return (bool) $task->delete();
    }

    /** Apply common query filters */
    private function applyFilters(\Illuminate\Database\Eloquent\Builder $query, array $filters): void
    {
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (isset($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (isset($filters['search'])) {
            $query->where('title', 'like', "%{$filters['search']}%");
        }

        if (isset($filters['overdue']) && $filters['overdue']) {
            $query->overdue();
        }

        if (isset($filters['due_date_from'])) {
            $query->whereDate('due_date', '>=', $filters['due_date_from']);
        }

        if (isset($filters['due_date_to'])) {
            $query->whereDate('due_date', '<=', $filters['due_date_to']);
        }
    }
}

