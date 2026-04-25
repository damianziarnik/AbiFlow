<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectCollection;
use App\Http\Resources\ProjectResource;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ProjectController – REST API controller for project CRUD operations.
 * Delegates all business logic to ProjectService (Single Responsibility).
 */
class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $service
    ) {}

    /**
     * GET /api/projects
     * Returns paginated project list with task stats, column config and filter options.
     */
    public function index(Request $request): ProjectCollection
    {
        $filters = $request->only(['status', 'search', 'owner_id']);
        $perPage = (int) $request->get('per_page', 15);

        $projects = $this->service->getAll($filters, $perPage);

        return new ProjectCollection($projects);
    }

    /**
     * POST /api/projects
     * Creates a new project and returns the created resource.
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $data = array_merge(
            $request->validated(),
            ['owner_id' => $request->user()?->id ?? 1] // fallback for development
        );

        $project = $this->service->create($data);

        return response()->json(
            new ProjectResource($project->load('owner')),
            JsonResponse::HTTP_CREATED
        );
    }

    /**
     * GET /api/projects/{id}
     * Returns full project details with tasks and owner loaded.
     */
    public function show(int $id): JsonResponse
    {
        $project = $this->service->getById($id);

        return response()->json(new ProjectResource($project));
    }

    /**
     * PUT/PATCH /api/projects/{id}
     * Updates an existing project and returns updated resource.
     */
    public function update(UpdateProjectRequest $request, int $id): JsonResponse
    {
        $project = $this->service->update($id, $request->validated());

        return response()->json(new ProjectResource($project->load('owner')));
    }

    /**
     * DELETE /api/projects/{id}
     * Soft-deletes a project and returns a 204 No Content response.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json(null, JsonResponse::HTTP_NO_CONTENT);
    }
}

