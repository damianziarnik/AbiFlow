<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskCollection;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TaskController – REST API controller for task CRUD operations.
 * Tasks are nested under projects: /api/projects/{project}/tasks.
 * Delegates all business logic to TaskService (Single Responsibility).
 */
class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $service
    ) {}

    /**
     * GET /api/projects/{project}/tasks
     * Returns paginated task list with column config and filter options.
     */
    public function index(Request $request, int $projectId): TaskCollection
    {
        $filters = $request->only([
            'status', 'priority', 'assigned_to',
            'search', 'overdue', 'due_date_from', 'due_date_to',
        ]);
        $perPage = (int) $request->get('per_page', 15);

        $tasks = $this->service->getAllForProject($projectId, $filters, $perPage);

        return new TaskCollection($tasks);
    }

    /**
     * POST /api/projects/{project}/tasks
     * Creates a new task for the given project.
     */
    public function store(StoreTaskRequest $request, int $projectId): JsonResponse
    {
        $data = array_merge(
            $request->validated(),
            [
                'project_id' => $projectId,
                'created_by' => $request->user()?->id ?? 1,
            ]
        );

        $task = $this->service->create($data);

        return response()->json(
            new TaskResource($task->load(['project', 'assignee', 'creator'])),
            JsonResponse::HTTP_CREATED
        );
    }

    /**
     * GET /api/projects/{project}/tasks/{task}
     * Returns full task details with all relations.
     */
    public function show(int $projectId, int $id): JsonResponse
    {
        $task = $this->service->getById($id);

        return response()->json(new TaskResource($task));
    }

    /**
     * PUT/PATCH /api/projects/{project}/tasks/{task}
     * Updates an existing task and returns updated resource.
     */
    public function update(UpdateTaskRequest $request, int $projectId, int $id): JsonResponse
    {
        $task = $this->service->update($id, $request->validated());

        return response()->json(new TaskResource($task->load(['project', 'assignee', 'creator'])));
    }

    /**
     * DELETE /api/projects/{project}/tasks/{task}
     * Soft-deletes a task and returns 204 No Content.
     */
    public function destroy(int $projectId, int $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json(null, JsonResponse::HTTP_NO_CONTENT);
    }

    /**
     * GET /api/projects/{project}/tasks/widget/status
     * Returns task status counts for dashboard widget.
     */
    public function statusWidget(int $projectId): JsonResponse
    {
        $stats = $this->service->getStatusWidget($projectId);

        return response()->json([
            'data' => $stats,
            'meta' => [
                'project_id'    => $projectId,
                'status_options'=> \App\Enums\TaskStatus::options(),
            ],
        ]);
    }
}

