<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Repositories\Contracts\ProjectRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ProjectRepository implements ProjectRepositoryInterface
{
    public function __construct(
        private readonly Project $model
    ) {}

    public function all(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with('owner');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        if (isset($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function allWithStats(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with(['owner'])
            ->withCount([
                'tasks',
                'tasks as tasks_todo_count'        => fn($q) => $q->where('status', 'todo'),
                'tasks as tasks_in_progress_count' => fn($q) => $q->where('status', 'in_progress'),
                'tasks as tasks_done_count'         => fn($q) => $q->where('status', 'done'),
            ]);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        if (isset($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Model
    {
        return $this->model->newQuery()->findOrFail($id);
    }

    public function findWithRelations(int $id): Project
    {
        return $this->model->newQuery()
            ->with(['owner', 'tasks.assignee', 'tasks.creator'])
            ->withCount(['tasks'])
            ->findOrFail($id);
    }

    public function findByOwner(int $ownerId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->where('owner_id', $ownerId)
            ->with('owner')
            ->withCount('tasks')
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): Model
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(int $id, array $data): Model
    {
        $project = $this->findById($id);
        $project->update($data);

        return $project->fresh('owner');
    }

    public function delete(int $id): bool
    {
        $project = $this->findById($id);

        return (bool) $project->delete();
    }
}

