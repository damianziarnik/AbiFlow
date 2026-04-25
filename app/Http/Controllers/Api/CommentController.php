<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Requests\Comment\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * CommentController – REST API controller for comment CRUD operations.
 * Comments are nested under tasks: /api/tasks/{task}/comments.
 * Delegates all business logic to CommentService (Single Responsibility).
 */
class CommentController extends Controller
{
    public function __construct(
        private readonly CommentService $service
    ) {}

    /**
     * GET /api/tasks/{task}/comments
     * Returns paginated comments for a given task.
     */
    public function index(int $taskId): ResourceCollection
    {
        $comments = $this->service->getAllForTask($taskId);

        return CommentResource::collection($comments);
    }

    /**
     * POST /api/tasks/{task}/comments
     * Creates a new comment on the given task.
     */
    public function store(StoreCommentRequest $request, int $taskId): JsonResponse
    {
        $data = array_merge(
            $request->validated(),
            [
                'task_id' => $taskId,
                'user_id' => $request->user()?->id ?? 1,
            ]
        );

        $comment = $this->service->create($data);

        return response()->json(
            new CommentResource($comment),
            JsonResponse::HTTP_CREATED
        );
    }

    /**
     * GET /api/tasks/{task}/comments/{comment}
     * Returns a single comment.
     */
    public function show(int $taskId, int $id): JsonResponse
    {
        $comment = $this->service->getById($id);

        return response()->json(new CommentResource($comment->load('author')));
    }

    /**
     * PUT/PATCH /api/tasks/{task}/comments/{comment}
     * Updates comment content and returns the updated resource.
     */
    public function update(UpdateCommentRequest $request, int $taskId, int $id): JsonResponse
    {
        $comment = $this->service->update($id, $request->validated());

        return response()->json(new CommentResource($comment));
    }

    /**
     * DELETE /api/tasks/{task}/comments/{comment}
     * Soft-deletes a comment and returns 204 No Content.
     */
    public function destroy(int $taskId, int $id): JsonResponse
    {
        $this->service->delete($id);

        return response()->json(null, JsonResponse::HTTP_NO_CONTENT);
    }
}

